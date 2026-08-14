<?php

namespace App\Tests\Service;

use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Service\CartService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

class CartServiceTest extends TestCase
{
    private RequestStack $requestStack;
    private Session $session;
    private ProductRepository $productRepository;
    private CartService $cartService;

    protected function setUp(): void
    {
        /*
         * Session stockée uniquement en mémoire.
         *
         * Chaque test démarre donc avec une session totalement vide.
         */
        $this->session = new Session(
            new MockArraySessionStorage()
        );

        $request = new Request();
        $request->setSession($this->session);

        $this->requestStack = new RequestStack();
        $this->requestStack->push($request);

        $this->productRepository = $this->createMock(
            ProductRepository::class
        );

        $this->cartService = new CartService(
            $this->requestStack,
            $this->productRepository
        );
    }

    private function createProductWithId(int $id): Product
    {
        $product = new Product();

        $reflection = new \ReflectionClass($product);

        $idProperty = $reflection->getProperty('id');
        $idProperty->setValue($product, $id);

        return $product;
    }

    public function testAddProductToCart(): void
    {
        $product = $this->createProductWithId(1);

        $this->cartService->add($product, 'M');

        $cart = $this->cartService->getCart();

        $this->assertArrayHasKey(
            '1_M',
            $cart
        );

        $this->assertSame(
            1,
            $cart['1_M']['productId']
        );

        $this->assertSame(
            'M',
            $cart['1_M']['size']
        );

        $this->assertSame(
            1,
            $cart['1_M']['quantity']
        );
    }

    public function testAddingSameProductAndSizeIncreasesQuantity(): void
    {
        $product = $this->createProductWithId(1);

        $this->cartService->add($product, 'M');
        $this->cartService->add($product, 'M');

        $cart = $this->cartService->getCart();

        $this->assertSame(
            2,
            $cart['1_M']['quantity']
        );
    }

    public function testDifferentSizesCreateDifferentCartLines(): void
    {
        $product = $this->createProductWithId(1);

        $this->cartService->add($product, 'M');
        $this->cartService->add($product, 'L');

        $cart = $this->cartService->getCart();

        $this->assertCount(
            2,
            $cart
        );

        $this->assertArrayHasKey(
            '1_M',
            $cart
        );

        $this->assertArrayHasKey(
            '1_L',
            $cart
        );
    }

    public function testRemoveProductFromCart(): void
    {
        $product = $this->createProductWithId(1);

        $this->cartService->add($product, 'M');

        $this->cartService->remove('1_M');

        $cart = $this->cartService->getCart();

        $this->assertArrayNotHasKey(
            '1_M',
            $cart
        );
    }

    public function testClearCart(): void
    {
        $product = $this->createProductWithId(1);

        $this->cartService->add($product, 'M');

        $this->cartService->clear();

        $this->assertSame(
            [],
            $this->cartService->getCart()
        );
    }

    public function testCountReturnsTotalQuantity(): void
    {
        $product = $this->createProductWithId(1);

        $this->cartService->add($product, 'M');
        $this->cartService->add($product, 'M');
        $this->cartService->add($product, 'L');

        $this->assertSame(
            3,
            $this->cartService->count()
        );
    }
}