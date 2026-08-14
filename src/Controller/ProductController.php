<?php

namespace App\Controller;

use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProductController extends AbstractController
{
    #[Route('/products', name: 'app_products')]
    public function index(
        Request $request,
        ProductRepository $productRepository,
    ): Response {
        $priceRange = $request->query->get('price');

        $products = $productRepository->findByPriceRange($priceRange);

        return $this->render('product/index.html.twig', [
            'products' => $products,
            'selectedPriceRange' => $priceRange,
        ]);
    }

    #[Route('/product/{id}', name: 'app_product_show', requirements: ['id' => '\d+'])]
    public function show(
        Product $product,
        Request $request,
        CartService $cartService,
    ): Response {
        $sizes = ['XS', 'S', 'M', 'L', 'XL'];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(
                'add_to_cart_' . $product->getId(),
                $request->request->get('_token')
            )) {
                throw $this->createAccessDeniedException(
                    'Jeton CSRF invalide.'
                );
            }

            $size = strtoupper(
                (string) $request->request->get('size')
            );

            if (!in_array($size, $sizes, true)) {
                $this->addFlash(
                    'error',
                    'Veuillez sélectionner une taille valide.'
                );

                return $this->redirectToRoute('app_product_show', [
                    'id' => $product->getId(),
                ]);
            }

            if ($product->getStockForSize($size) <= 0) {
                $this->addFlash(
                    'error',
                    'Cette taille est actuellement indisponible.'
                );

                return $this->redirectToRoute('app_product_show', [
                    'id' => $product->getId(),
                ]);
            }

            $cartService->add($product, $size);

            $this->addFlash(
                'success',
                sprintf(
                    '%s - taille %s a été ajouté au panier.',
                    $product->getName(),
                    $size
                )
            );

            return $this->redirectToRoute('app_product_show', [
                'id' => $product->getId(),
            ]);
        }

        return $this->render('product/show.html.twig', [
            'product' => $product,
            'sizes' => $sizes,
        ]);
    }
}