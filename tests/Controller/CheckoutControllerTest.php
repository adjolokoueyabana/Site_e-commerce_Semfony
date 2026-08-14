<?php

namespace App\Tests\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\User;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Service\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Checkout\Session;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class CheckoutControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();

        $this->client = static::createClient();

        /*
         * On conserve le même kernel pendant les différentes
         * requêtes HTTP d'un même test.
         *
         * Cela permet notamment de conserver les mocks.
         */
        $this->client->disableReboot();

        $this->entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $this->clearDatabase();
    }

    private function clearDatabase(): void
    {
        $connection = $this->entityManager->getConnection();

        $connection->executeStatement(
            'SET FOREIGN_KEY_CHECKS = 0'
        );

        $connection->executeStatement(
            'DELETE FROM order_item'
        );

        $connection->executeStatement(
            'DELETE FROM `order`'
        );

        $connection->executeStatement(
            'DELETE FROM product'
        );

        $connection->executeStatement(
            'DELETE FROM user'
        );

        $connection->executeStatement(
            'SET FOREIGN_KEY_CHECKS = 1'
        );
    }

    private function createUser(): User
    {
        $passwordHasher = static::getContainer()->get(
            UserPasswordHasherInterface::class
        );

        $user = new User();

        $user
            ->setName('Test User')
            ->setEmail('checkout@test.local')
            ->setDeliveryAddress('10 Test Street')
            ->setRoles(['ROLE_USER'])
            ->setIsVerified(true);

        $user->setPassword(
            $passwordHasher->hashPassword(
                $user,
                'Test123!'
            )
        );

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function createProduct(): Product
    {
        $product = new Product();

        $product
            ->setName('Produit test')
            ->setPrice('29.90')
            ->setImage('1.jpeg')
            ->setIsFeatured(false)
            ->setStockXs(2)
            ->setStockS(2)
            ->setStockM(2)
            ->setStockL(2)
            ->setStockXl(2);

        $this->entityManager->persist($product);
        $this->entityManager->flush();

        return $product;
    }

    private function addProductToCart(
        User $user,
        Product $product
    ): void {
        $this->client->loginUser($user);

        /*
         * Ouverture réelle de la fiche produit.
         */
        $crawler = $this->client->request(
            'GET',
            '/product/' . $product->getId()
        );

        $this->assertResponseIsSuccessful();

        /*
         * Récupération du token CSRF du formulaire
         * d'ajout au panier.
         */
        $addToCartToken = $crawler
            ->filter(
                'form[action="/product/' .
                $product->getId() .
                '"] input[name="_token"]'
            )
            ->attr('value');

        /*
         * Ajout réel au panier.
         */
        $this->client->request(
            'POST',
            '/product/' . $product->getId(),
            [
                'size' => 'M',
                '_token' => $addToCartToken,
            ]
        );

        $this->assertResponseRedirects(
            '/product/' . $product->getId()
        );
    }

    /**
     * TEST 1
     *
     * Un panier valide doit rediriger vers Stripe.
     */
    public function testCheckoutRedirectsToStripe(): void
    {
        $user = $this->createUser();
        $product = $this->createProduct();

        $this->addProductToCart(
            $user,
            $product
        );

        $crawler = $this->client->request(
            'GET',
            '/cart'
        );

        $this->assertResponseIsSuccessful();

        $this->assertStringContainsString(
            'Produit test',
            (string) $this->client
                ->getResponse()
                ->getContent()
        );

        $checkoutToken = $crawler
            ->filter(
                'form[action="/checkout"] input[name="_token"]'
            )
            ->attr('value');

        /*
         * Fausse session Stripe :
         * aucune vraie requête vers Stripe.
         */
        $stripeSession = Session::constructFrom([
            'url' => 'https://checkout.stripe.test/session',
        ]);

        $stripeService = $this->createMock(
            StripeService::class
        );

        $stripeService
            ->expects($this->once())
            ->method('createCheckoutSession')
            ->willReturn($stripeSession);

        static::getContainer()->set(
            StripeService::class,
            $stripeService
        );

        $this->client->request(
            'POST',
            '/checkout',
            [
                '_token' => $checkoutToken,
            ]
        );

        $this->assertResponseRedirects(
            'https://checkout.stripe.test/session'
        );
    }

    /**
     * TEST 2
     *
     * Un panier vide doit revenir au panier
     * sans démarrer Stripe.
     */
    public function testCheckoutWithEmptyCartRedirectsToCart(): void
    {
        $user = $this->createUser();

        $this->client->loginUser($user);

        /*
         * Pour ce test, on simule uniquement
         * une validation CSRF réussie.
         */
        $csrfTokenManager = $this->createMock(
            CsrfTokenManagerInterface::class
        );

        $csrfTokenManager
            ->expects($this->once())
            ->method('isTokenValid')
            ->willReturn(true);

        static::getContainer()->set(
            'security.csrf.token_manager',
            $csrfTokenManager
        );

        $this->client->request(
            'POST',
            '/checkout',
            [
                '_token' => 'fake-valid-token',
            ]
        );

        $this->assertResponseRedirects(
            '/cart'
        );
    }

    /**
     * TEST 3
     *
     * Un paiement Stripe confirmé doit :
     * - créer Order ;
     * - créer OrderItem ;
     * - diminuer le stock ;
     * - vider le panier.
     */
    public function testSuccessfulCheckoutCreatesOrderAndOrderItems(): void
    {
        $user = $this->createUser();
        $product = $this->createProduct();

        /*
         * Stock M initial : 2.
         */
        $this->assertSame(
            2,
            $product->getStockM()
        );

        $this->addProductToCart(
            $user,
            $product
        );

        $stripeSession = Session::constructFrom([
            'payment_status' => 'paid',
        ]);

        $stripeService = $this->createMock(
            StripeService::class
        );

        $stripeService
            ->expects($this->once())
            ->method('retrieveCheckoutSession')
            ->with('cs_test_success_123')
            ->willReturn($stripeSession);

        static::getContainer()->set(
            StripeService::class,
            $stripeService
        );

        $this->client->request(
            'GET',
            '/checkout/success?session_id=cs_test_success_123'
        );

        $this->assertResponseIsSuccessful();

        $this->assertStringContainsString(
            'Merci pour votre commande',
            (string) $this->client
                ->getResponse()
                ->getContent()
        );

        /*
         * Vérification de la commande.
         */
        $orderRepository = static::getContainer()->get(
            OrderRepository::class
        );

        $order = $orderRepository->findOneBy([
            'stripeSessionId' => 'cs_test_success_123',
        ]);

        $this->assertInstanceOf(
            Order::class,
            $order
        );

        $this->assertSame(
            'paid',
            $order->getStatus()
        );

        $this->assertSame(
            '29.90',
            $order->getTotal()
        );

        $this->assertSame(
            $user->getId(),
            $order->getUser()?->getId()
        );

        /*
         * Vérification de la ligne de commande.
         */
        $this->assertCount(
            1,
            $order->getOrderItems()
        );

        /** @var OrderItem $orderItem */
        $orderItem = $order
            ->getOrderItems()
            ->first();

        $this->assertInstanceOf(
            OrderItem::class,
            $orderItem
        );

        $this->assertSame(
            $product->getId(),
            $orderItem->getProduct()?->getId()
        );

        $this->assertSame(
            'M',
            $orderItem->getSize()
        );

        $this->assertSame(
            1,
            $orderItem->getQuantity()
        );

        $this->assertSame(
            '29.90',
            $orderItem->getUnitPrice()
        );

        /*
         * On vide l'EntityManager afin de vérifier
         * le stock réellement enregistré en base.
         */
        $productId = $product->getId();

        $this->entityManager->clear();

        $productRepository = static::getContainer()->get(
            ProductRepository::class
        );

        $updatedProduct = $productRepository->find(
            $productId
        );

        $this->assertInstanceOf(
            Product::class,
            $updatedProduct
        );

        /*
         * 2 - 1 acheté = 1 restant.
         */
        $this->assertSame(
            1,
            $updatedProduct->getStockM()
        );

        /*
         * Vérification du panier vidé.
         */
        $crawler = $this->client->request(
            'GET',
            '/cart'
        );

        $this->assertResponseIsSuccessful();

        $this->assertStringContainsString(
            'Votre panier est vide',
            $crawler->text()
        );
    }

    /**
     * TEST 4
     *
     * Si le stock devient insuffisant entre
     * l'ajout au panier et le checkout :
     *
     * - Stripe ne doit jamais être appelé ;
     * - l'utilisateur doit revenir au panier.
     */
    public function testCheckoutWithInsufficientStockDoesNotCallStripe(): void
    {
        $user = $this->createUser();
        $product = $this->createProduct();

        $productId = $product->getId();

        /*
         * Le produit est ajouté au panier pendant
         * qu'il possède encore du stock.
         */
        $this->addProductToCart(
            $user,
            $product
        );

        /*
         * On simule ensuite qu'un autre client
         * achète les derniers exemplaires M.
         *
         * On modifie directement la base pour
         * reproduire ce changement externe.
         */
        $connection = $this->entityManager
            ->getConnection();

        $connection->executeStatement(
            'UPDATE product SET stock_m = 0 WHERE id = ?',
            [
                $productId,
            ]
        );

        /*
         * Très important :
         * Doctrine avait encore en mémoire le produit
         * avec stock M = 2.
         *
         * clear() force la prochaine requête à relire
         * la valeur réelle depuis la base.
         */
        $this->entityManager->clear();

        /*
         * Vérification préalable :
         * la base contient réellement stock M = 0.
         */
        $productRepository = static::getContainer()->get(
            ProductRepository::class
        );

        $updatedProduct = $productRepository->find(
            $productId
        );

        $this->assertInstanceOf(
            Product::class,
            $updatedProduct
        );

        $this->assertSame(
            0,
            $updatedProduct->getStockM()
        );

        /*
         * Stripe ne doit surtout jamais être appelé.
         */
        $stripeService = $this->createMock(
            StripeService::class
        );

        $stripeService
            ->expects($this->never())
            ->method('createCheckoutSession');

        static::getContainer()->set(
            StripeService::class,
            $stripeService
        );

        /*
         * Le panier existe toujours dans la session.
         * On l'ouvre pour récupérer son vrai token CSRF.
         */
        $crawler = $this->client->request(
            'GET',
            '/cart'
        );

        $this->assertResponseIsSuccessful();

        $checkoutToken = $crawler
            ->filter(
                'form[action="/checkout"] input[name="_token"]'
            )
            ->attr('value');

        /*
         * Tentative de checkout.
         */
        $this->client->request(
            'POST',
            '/checkout',
            [
                '_token' => $checkoutToken,
            ]
        );

        /*
         * Pas de Stripe :
         * retour vers le panier.
         */
        $this->assertResponseRedirects(
            '/cart'
        );

        /*
         * On suit la redirection pour contrôler
         * le message utilisateur.
         */
        $this->client->followRedirect();

        $this->assertResponseIsSuccessful();

        $this->assertStringContainsString(
            'Stock insuffisant pour Produit test en taille M',
            (string) $this->client
                ->getResponse()
                ->getContent()
        );
    }
}