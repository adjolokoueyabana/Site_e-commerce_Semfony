<?php

namespace App\Controller;

use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CartController extends AbstractController
{
    #[Route(
        '/cart',
        name: 'app_cart'
    )]
    public function index(
        CartService $cartService
    ): Response {
        return $this->render(
            'cart/index.html.twig',
            [
                'cart' => $cartService->getDetailedCart(),
                'total' => $cartService->getTotal(),
            ]
        );
    }

    #[Route(
        '/cart/update/{key}',
        name: 'app_cart_update',
        methods: ['POST']
    )]
    public function update(
        string $key,
        Request $request,
        CartService $cartService,
    ): Response {
        if (!$this->isCsrfTokenValid(
            'update_cart_' . $key,
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton CSRF invalide.'
            );
        }

        $quantity = (int) $request->request->get(
            'quantity',
            1
        );

        $cartService->updateQuantity(
            $key,
            $quantity
        );

        return $this->redirectToRoute(
            'app_cart'
        );
    }

    #[Route(
        '/cart/remove/{key}',
        name: 'app_cart_remove',
        methods: ['POST']
    )]
    public function remove(
        string $key,
        Request $request,
        CartService $cartService,
    ): Response {
        if (!$this->isCsrfTokenValid(
            'remove_cart_' . $key,
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton CSRF invalide.'
            );
        }

        $cartService->remove($key);

        $this->addFlash(
            'success',
            'Le produit a été retiré du panier.'
        );

        return $this->redirectToRoute(
            'app_cart'
        );
    }
}