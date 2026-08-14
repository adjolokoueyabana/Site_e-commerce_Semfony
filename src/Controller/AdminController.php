<?php

namespace App\Controller;

use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('', name: 'app_admin')]
    public function index(): Response
    {
        return $this->redirectToRoute('app_admin_products');
    }

    #[Route('/products', name: 'app_admin_products')]
    public function products(
        Request $request,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $newProduct = new Product();

        $newProduct
            ->setStockXs(2)
            ->setStockS(2)
            ->setStockM(2)
            ->setStockL(2)
            ->setStockXl(2)
            ->setIsFeatured(false);

        $form = $this->createForm(
            ProductType::class,
            $newProduct,
            [
                'submit_label' => 'AJOUTER',
            ]
        );

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($newProduct);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le produit a été ajouté avec succès.'
            );

            return $this->redirectToRoute('app_admin_products');
        }

        return $this->render('admin/products.html.twig', [
            'products' => $productRepository->findBy(
                [],
                ['id' => 'ASC']
            ),
            'addProductForm' => $form,
        ]);
    }

    #[Route('/orders', name: 'app_admin_orders')]
    public function orders(
        OrderRepository $orderRepository,
    ): Response {
        return $this->render('admin/orders.html.twig', [
            'orders' => $orderRepository->findBy(
                [],
                ['createdAt' => 'DESC']
            ),
        ]);
    }

    #[Route(
        '/product/{id}/edit',
        name: 'app_admin_product_edit',
        requirements: ['id' => '\d+']
    )]
    public function edit(
        Product $product,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $form = $this->createForm(
            ProductType::class,
            $product,
            [
                'submit_label' => 'MODIFIER',
            ]
        );

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash(
                'success',
                sprintf(
                    'Le produit "%s" a été modifié.',
                    $product->getName()
                )
            );

            return $this->redirectToRoute('app_admin_products');
        }

        return $this->render('admin/edit.html.twig', [
            'product' => $product,
            'productForm' => $form,
        ]);
    }

    #[Route(
        '/product/{id}/delete',
        name: 'app_admin_product_delete',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function delete(
        Product $product,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete_product_' . $product->getId(),
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton CSRF invalide.'
            );
        }

        try {
            $entityManager->remove($product);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le produit a été supprimé.'
            );
        } catch (\Throwable) {
            $this->addFlash(
                'error',
                'Ce produit ne peut pas être supprimé car il est déjà utilisé dans une commande.'
            );
        }

        return $this->redirectToRoute('app_admin_products');
    }
}