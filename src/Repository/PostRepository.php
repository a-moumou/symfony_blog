<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Post;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Post>
 */
class PostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }

    /**
     * @return Post[]
     */
    public function findAllOrderedByDate(): array
    {
        $dql = "SELECT p FROM App\Entity\Post p ORDER BY p.createdAt DESC";
        return $this->getEntityManager()->createQuery($dql)->getResult();
    }

    /**
     * @return Post[]
     */
    public function findPublishedOrderedByDate(): array
    {
        $dql = "SELECT p FROM App\Entity\Post p 
                WHERE p.publishedAt IS NOT NULL AND p.publishedAt <= :now 
                ORDER BY p.publishedAt DESC";
        return $this->getEntityManager()
            ->createQuery($dql)
            ->setParameter('now', new \DateTime())
            ->getResult();
    }

    /**
     * @return Post[]
     */
    public function findPublishedByCategory(?int $categoryId = null): array
    {
        $dql = "SELECT p FROM App\Entity\Post p 
                WHERE p.publishedAt IS NOT NULL AND p.publishedAt <= :now";
        
        if ($categoryId !== null) {
            $dql .= " AND p.category = :categoryId";
        }
        
        $dql .= " ORDER BY p.publishedAt DESC";
        
        $query = $this->getEntityManager()
            ->createQuery($dql)
            ->setParameter('now', new \DateTime());
        
        if ($categoryId !== null) {
            $query->setParameter('categoryId', $categoryId);
        }
        
        return $query->getResult();
    }

    public function findById(int $id): ?Post
    {
        $dql = "SELECT p FROM App\Entity\Post p WHERE p.id = :id";
        
        return $this->getEntityManager()
            ->createQuery($dql)
            ->setParameter('id', $id)
            ->getOneOrNullResult();
    }

    /**
     * @return Post[]
     */
    public function findRecentPosts(int $limit = 5): array
    {
        $dql = "SELECT p FROM App\Entity\Post p ORDER BY p.createdAt DESC";
        
        return $this->getEntityManager()
            ->createQuery($dql)
            ->setMaxResults($limit)
            ->getResult();
    }

    /**
     * @return Post[]
     */
    public function searchByTitle(string $searchTerm): array
    {
        $dql = "SELECT p FROM App\Entity\Post p WHERE p.title LIKE :search ORDER BY p.createdAt DESC";
        
        return $this->getEntityManager()
            ->createQuery($dql)
            ->setParameter('search', '%' . $searchTerm . '%')
            ->getResult();
    }

    /**
     * @return Post[]
     */
    public function searchPublished(string $searchTerm, ?int $categoryId = null): array
    {
        $dql = "SELECT p FROM App\Entity\Post p 
                WHERE p.publishedAt IS NOT NULL AND p.publishedAt <= :now 
                AND p.title LIKE :search";
        
        if ($categoryId !== null) {
            $dql .= " AND p.category = :categoryId";
        }
        
        $dql .= " ORDER BY p.publishedAt DESC";
        
        $query = $this->getEntityManager()
            ->createQuery($dql)
            ->setParameter('now', new \DateTime())
            ->setParameter('search', '%' . $searchTerm . '%');
        
        if ($categoryId !== null) {
            $query->setParameter('categoryId', $categoryId);
        }
        
        return $query->getResult();
    }
}
