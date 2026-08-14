<?php

namespace App\Service;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class CartService
{
    private const CART_KEY = 'cart';

    public function __construct(
        private RequestStack $requestStack,
        private ProductRepository $productRepository,
    ) {
    }

    private function getSession(): SessionInterface
    {
        return $this->requestStack->getSession();
    }

    public function add(Product $product, string $size): void
    {
        $cart = $this->getSession()->get(
            self::CART_KEY,
            []
        );

        $size = strtoupper($size);

        $key = $product->getId() . '_' . $size;

        if (isset($cart[$key])) {
            $cart[$key]['quantity']++;
        } else {
            $cart[$key] = [
                'productId' => $product->getId(),
                'size' => $size,
                'quantity' => 1,
            ];
        }

        $this->getSession()->set(
            self::CART_KEY,
            $cart
        );
    }

    public function getCart(): array
    {
        return $this->getSession()->get(
            self::CART_KEY,
            []
        );
    }

    public function getDetailedCart(): array
    {
        $detailedCart = [];

        foreach ($this->getCart() as $key => $item) {
            $product = $this->productRepository->find(
                $item['productId']
            );

            if (!$product instanceof Product) {
                continue;
            }

            $quantity = (int) $item['quantity'];
            $price = (float) $product->getPrice();

            $detailedCart[] = [
                'key' => $key,
                'product' => $product,
                'size' => $item['size'],
                'quantity' => $quantity,
                'subtotal' => $price * $quantity,
            ];
        }

        return $detailedCart;
    }

    public function updateQuantity(
        string $key,
        int $quantity
    ): void {
        $cart = $this->getCart();

        if (!isset($cart[$key])) {
            return;
        }

        /*
         * Une quantité à 0 ou négative
         * supprime complètement la ligne.
         */
        if ($quantity <= 0) {
            unset($cart[$key]);

            $this->getSession()->set(
                self::CART_KEY,
                $cart
            );

            return;
        }

        /*
         * On limite également la quantité
         * au stock réellement disponible.
         */
        $product = $this->productRepository->find(
            $cart[$key]['productId']
        );

        if (!$product instanceof Product) {
            unset($cart[$key]);

            $this->getSession()->set(
                self::CART_KEY,
                $cart
            );

            return;
        }

        $size = $cart[$key]['size'];

        $availableStock = $product->getStockForSize(
            $size
        );

        /*
         * Impossible d'avoir plus dans le panier
         * que le stock actuellement disponible.
         */
        $quantity = min(
            $quantity,
            $availableStock
        );

        if ($quantity <= 0) {
            unset($cart[$key]);
        } else {
            $cart[$key]['quantity'] = $quantity;
        }

        $this->getSession()->set(
            self::CART_KEY,
            $cart
        );
    }

    public function remove(string $key): void
    {
        $cart = $this->getCart();

        if (isset($cart[$key])) {
            unset($cart[$key]);
        }

        $this->getSession()->set(
            self::CART_KEY,
            $cart
        );
    }

    public function clear(): void
    {
        $this->getSession()->remove(
            self::CART_KEY
        );
    }

    public function count(): int
    {
        $count = 0;

        foreach ($this->getCart() as $item) {
            $count += (int) $item['quantity'];
        }

        return $count;
    }

    public function getTotal(): float
    {
        $total = 0;

        foreach ($this->getDetailedCart() as $item) {
            $total += $item['subtotal'];
        }

        return $total;
    }
}