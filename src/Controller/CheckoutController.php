<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use App\Repository\OrderRepository;
use App\Service\CartService;
use App\Service\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class CheckoutController extends AbstractController
{
    #[Route(
        '/checkout',
        name: 'app_checkout',
        methods: ['POST']
    )]
    public function checkout(
        Request $request,
        CartService $cartService,
        StripeService $stripeService,
    ): Response {
        if (!$this->isCsrfTokenValid(
            'checkout',
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton CSRF invalide.'
            );
        }

        $cart = $cartService->getDetailedCart();

        if ($cart === []) {
            $this->addFlash(
                'error',
                'Votre panier est vide.'
            );

            return $this->redirectToRoute('app_cart');
        }

        /*
         * Vérification du stock AVANT Stripe.
         */
        foreach ($cart as $cartItem) {
            $product = $cartItem['product'];
            $size = $cartItem['size'];
            $quantity = $cartItem['quantity'];

            if (
                $product->getStockForSize($size)
                < $quantity
            ) {
                $this->addFlash(
                    'error',
                    sprintf(
                        'Stock insuffisant pour %s en taille %s.',
                        $product->getName(),
                        $size
                    )
                );

                return $this->redirectToRoute(
                    'app_cart'
                );
            }
        }

        $successUrl = $this->generateUrl(
            'app_checkout_success',
            [],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $cancelUrl = $this->generateUrl(
            'app_checkout_cancel',
            [],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $user = $this->getUser();

        $customerEmail = $user instanceof User
            ? $user->getEmail()
            : null;

        $checkoutSession = $stripeService->createCheckoutSession(
            $cart,
            $successUrl,
            $cancelUrl,
            $customerEmail,
        );

        if ($checkoutSession->url === null) {
            throw new \RuntimeException(
                'Stripe n’a pas retourné d’URL de paiement.'
            );
        }

        return $this->redirect(
            $checkoutSession->url
        );
    }

    #[Route(
        '/checkout/success',
        name: 'app_checkout_success',
        methods: ['GET']
    )]
    public function success(
        Request $request,
        CartService $cartService,
        StripeService $stripeService,
        EntityManagerInterface $entityManager,
        OrderRepository $orderRepository,
    ): Response {
        $sessionId = (string) $request->query->get(
            'session_id'
        );

        if ($sessionId === '') {
            return $this->redirectToRoute(
                'app_cart'
            );
        }

        $checkoutSession = $stripeService
            ->retrieveCheckoutSession(
                $sessionId
            );

        if (
            $checkoutSession->payment_status
            !== 'paid'
        ) {
            $this->addFlash(
                'error',
                'Le paiement n’a pas été confirmé.'
            );

            return $this->redirectToRoute(
                'app_cart'
            );
        }

        /*
         * Empêche un doublon de commande et
         * une deuxième diminution du stock.
         */
        $existingOrder = $orderRepository->findOneBy([
            'stripeSessionId' => $sessionId,
        ]);

        if ($existingOrder instanceof Order) {
            return $this->render(
                'checkout/success.html.twig',
                [
                    'order' => $existingOrder,
                ]
            );
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException(
                'Vous devez être connecté pour enregistrer une commande.'
            );
        }

        $cart = $cartService->getDetailedCart();

        if ($cart === []) {
            return $this->redirectToRoute(
                'app_products'
            );
        }

        /*
         * Seconde vérification de sécurité.
         *
         * Le stock a pu changer entre la création
         * de la session Stripe et le retour du paiement.
         */
        foreach ($cart as $cartItem) {
            $product = $cartItem['product'];
            $size = $cartItem['size'];
            $quantity = $cartItem['quantity'];

            if (
                $product->getStockForSize($size)
                < $quantity
            ) {
                throw new \RuntimeException(
                    sprintf(
                        'Stock insuffisant pour %s en taille %s.',
                        $product->getName(),
                        $size
                    )
                );
            }
        }

        $order = new Order();

        $order
            ->setUser($user)
            ->setTotal(
                number_format(
                    $cartService->getTotal(),
                    2,
                    '.',
                    ''
                )
            )
            ->setCreatedAt(
                new \DateTimeImmutable()
            )
            ->setStripeSessionId(
                $sessionId
            )
            ->setStatus(
                'paid'
            );

        foreach ($cart as $cartItem) {
            $product = $cartItem['product'];

            $orderItem = new OrderItem();

            $orderItem
                ->setProduct($product)
                ->setSize(
                    $cartItem['size']
                )
                ->setQuantity(
                    $cartItem['quantity']
                )
                ->setUnitPrice(
                    number_format(
                        (float) $product->getPrice(),
                        2,
                        '.',
                        ''
                    )
                );

            $order->addOrderItem(
                $orderItem
            );

            $product->decreaseStockForSize(
                $cartItem['size'],
                $cartItem['quantity']
            );
        }

        $entityManager->persist(
            $order
        );

        $entityManager->flush();

        $cartService->clear();

        return $this->render(
            'checkout/success.html.twig',
            [
                'order' => $order,
            ]
        );
    }

    #[Route(
        '/checkout/cancel',
        name: 'app_checkout_cancel',
        methods: ['GET']
    )]
    public function cancel(): Response
    {
        $this->addFlash(
            'error',
            'Le paiement a été annulé. Votre panier a été conservé.'
        );

        return $this->redirectToRoute(
            'app_cart'
        );
    }
}