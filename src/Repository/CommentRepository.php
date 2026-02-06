<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Comment;
use App\Entity\Post;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Comment>
 */
class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }

    /**
     * @return Comment[]
     */
    public function findApprovedByPost(Post $post): array
    {
        $dql = "SELECT c FROM App\Entity\Comment c 
                WHERE c.post = :post AND c.status = :status 
                ORDER BY c.createdAt DESC";
        return $this->getEntityManager()
            ->createQuery($dql)
            ->setParameter('post', $post)
            ->setParameter('status', Comment::STATUS_APPROVED)
            ->getResult();
    }

    /**
     * @return Comment[]
     */
    public function findAllOrderedByDate(): array
    {
        $dql = "SELECT c FROM App\Entity\Comment c ORDER BY c.createdAt DESC";
        return $this->getEntityManager()->createQuery($dql)->getResult();
    }

    /**
     * @return Comment[]
     */
    public function findPending(): array
    {
        $dql = "SELECT c FROM App\Entity\Comment c WHERE c.status = :status ORDER BY c.createdAt DESC";
        return $this->getEntityManager()
            ->createQuery($dql)
            ->setParameter('status', Comment::STATUS_PENDING)
            ->getResult();
    }
}
