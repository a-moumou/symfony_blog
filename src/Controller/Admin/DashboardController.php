<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Repository\CommentRepository;
use App\Repository\PostRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Tableau de bord admin : résumé (articles, utilisateurs, commentaires).
 */
#[Route('/admin', name: 'app_admin_')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'dashboard', methods: ['GET'])]
    public function dashboard(
        PostRepository $postRepository,
        UserRepository $userRepository,
        CommentRepository $commentRepository
    ): Response {
        return $this->render('admin/dashboard.html.twig', [
            'posts_count' => count($postRepository->findAllOrderedByDate()),
            'users_count' => count($userRepository->findAllOrderedByName()),
            'comments_count' => count($commentRepository->findAllOrderedByDate()),
            'comments_pending' => count($commentRepository->findPending()),
        ]);
    }
}
