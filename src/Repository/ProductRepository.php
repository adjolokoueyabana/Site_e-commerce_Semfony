<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * Retourne les produits correspondant à une tranche de prix.
     *
     * Si aucune tranche n'est sélectionnée, tous les produits
     * sont retournés.
     *
     * @return Product[]
     */
    public function findByPriceRange(?string $priceRange): array
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->orderBy('p.id', 'ASC');

        switch ($priceRange) {
            case '10-29':
                $queryBuilder
                    ->andWhere('p.price >= :min')
                    ->andWhere('p.price < :max')
                    ->setParameter('min', 10)
                    ->setParameter('max', 29);
                break;

            case '29-35':
                $queryBuilder
                    ->andWhere('p.price >= :min')
                    ->andWhere('p.price < :max')
                    ->setParameter('min', 29)
                    ->setParameter('max', 35);
                break;

            case '35-50':
                $queryBuilder
                    ->andWhere('p.price >= :min')
                    ->andWhere('p.price <= :max')
                    ->setParameter('min', 35)
                    ->setParameter('max', 50);
                break;
        }

        return $queryBuilder
            ->getQuery()
            ->getResult();
    }
}