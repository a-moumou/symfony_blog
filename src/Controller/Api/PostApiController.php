<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Category;
use App\Entity\Post;
use App\Repository\CategoryRepository;
use App\Repository\PostRepository;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag(name: 'Articles', description: 'Gestion des articles')]
#[Route('/api/posts', name: 'api_post_')]
class PostApiController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    #[OA\Get(
        path: '/api/posts',
        summary: 'Liste tous les articles publiés',
        tags: ['Articles'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Liste des articles',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: new Model(type: Post::class))
                )
            )
        ]
    )]
    public function index(PostRepository $postRepository): JsonResponse
    {
        $posts = $postRepository->findPublishedOrderedByDate();
        
        $data = array_map(function (Post $post) {
            return [
                'id' => $post->getId(),
                'title' => $post->getTitle(),
                'content' => $post->getContent(),
                'publishedAt' => $post->getPublishedAt()?->format('Y-m-d H:i:s'),
                'author' => $post->getAuthor()?->getDisplayName(),
                'category' => $post->getCategory()?->getName(),
            ];
        }, $posts);

        return $this->json($data);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Get(
        path: '/api/posts/{id}',
        summary: 'Récupère un article par son ID',
        tags: ['Articles'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID de l\'article',
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Détails de l\'article',
                content: new OA\JsonContent(ref: new Model(type: Post::class))
            ),
            new OA\Response(
                response: 404,
                description: 'Article non trouvé'
            )
        ]
    )]
    public function show(Post $post): JsonResponse
    {
        return $this->json([
            'id' => $post->getId(),
            'title' => $post->getTitle(),
            'content' => $post->getContent(),
            'publishedAt' => $post->getPublishedAt()?->format('Y-m-d H:i:s'),
            'author' => $post->getAuthor()?->getDisplayName(),
            'category' => $post->getCategory()?->getName(),
            'picture' => $post->getPicture(),
        ]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    #[OA\Post(
        path: '/api/posts',
        summary: 'Crée un nouvel article',
        tags: ['Articles'],
        requestBody: new OA\RequestBody(
            description: 'Données de l\'article',
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'title', type: 'string', description: 'Titre de l\'article'),
                    new OA\Property(property: 'content', type: 'string', description: 'Contenu de l\'article'),
                    new OA\Property(property: 'categoryId', type: 'integer', nullable: true, description: 'ID de la catégorie'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Article créé avec succès',
                content: new OA\JsonContent(ref: new Model(type: Post::class))
            ),
            new OA\Response(
                response: 400,
                description: 'Données invalides'
            ),
            new OA\Response(
                response: 401,
                description: 'Non autorisé'
            )
        ]
    )]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        CategoryRepository $categoryRepository
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['title']) || !isset($data['content'])) {
            return $this->json(['error' => 'Title and content are required'], 400);
        }

        $post = new Post();
        $post->setTitle($data['title']);
        $post->setContent($data['content']);
        $post->setAuthor($this->getUser());
        $post->setPublishedAt(new \DateTime('now', new \DateTimeZone('Europe/Paris')));

        if (isset($data['categoryId']) && $data['categoryId']) {
            $category = $categoryRepository->find($data['categoryId']);
            if ($category) {
                $post->setCategory($category);
            }
        }

        $entityManager->persist($post);
        $entityManager->flush();

        return $this->json([
            'id' => $post->getId(),
            'title' => $post->getTitle(),
            'content' => $post->getContent(),
            'publishedAt' => $post->getPublishedAt()?->format('Y-m-d H:i:s'),
            'author' => $post->getAuthor()?->getDisplayName(),
            'category' => $post->getCategory()?->getName(),
        ], 201);
    }

    #[Route('/{id}', name: 'update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_ADMIN')]
    #[OA\Put(
        path: '/api/posts/{id}',
        summary: 'Met à jour un article',
        tags: ['Articles'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID de l\'article',
                schema: new OA\Schema(type: 'integer')
            )
        ],
        requestBody: new OA\RequestBody(
            description: 'Données de l\'article',
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'title', type: 'string'),
                    new OA\Property(property: 'content', type: 'string'),
                    new OA\Property(property: 'categoryId', type: 'integer', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Article mis à jour',
                content: new OA\JsonContent(ref: new Model(type: Post::class))
            ),
            new OA\Response(
                response: 404,
                description: 'Article non trouvé'
            )
        ]
    )]
    public function update(
        Post $post,
        Request $request,
        EntityManagerInterface $entityManager,
        CategoryRepository $categoryRepository
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (isset($data['title'])) {
            $post->setTitle($data['title']);
        }
        if (isset($data['content'])) {
            $post->setContent($data['content']);
        }
        if (isset($data['categoryId'])) {
            if ($data['categoryId']) {
                $category = $categoryRepository->find($data['categoryId']);
                if ($category) {
                    $post->setCategory($category);
                }
            } else {
                $post->setCategory(null);
            }
        }

        $entityManager->flush();

        return $this->json([
            'id' => $post->getId(),
            'title' => $post->getTitle(),
            'content' => $post->getContent(),
            'publishedAt' => $post->getPublishedAt()?->format('Y-m-d H:i:s'),
            'author' => $post->getAuthor()?->getDisplayName(),
            'category' => $post->getCategory()?->getName(),
        ]);
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    #[OA\Delete(
        path: '/api/posts/{id}',
        summary: 'Supprime un article',
        tags: ['Articles'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID de l\'article',
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'Article supprimé'
            ),
            new OA\Response(
                response: 404,
                description: 'Article non trouvé'
            )
        ]
    )]
    public function delete(Post $post, EntityManagerInterface $entityManager): JsonResponse
    {
        $entityManager->remove($post);
        $entityManager->flush();

        return $this->json(null, 204);
    }

    #[Route('/{id}/toggle-publish', name: 'toggle_publish', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    #[OA\Post(
        path: '/api/posts/{id}/toggle-publish',
        summary: 'Publie ou dépublie un article',
        tags: ['Articles'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID de l\'article',
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Statut de publication mis à jour',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'published', type: 'boolean'),
                        new OA\Property(property: 'publishedAt', type: 'string', nullable: true),
                    ]
                )
            )
        ]
    )]
    public function togglePublish(Post $post, EntityManagerInterface $entityManager): JsonResponse
    {
        if ($post->getPublishedAt() === null) {
            $post->setPublishedAt(new \DateTime('now', new \DateTimeZone('Europe/Paris')));
        } else {
            $post->setPublishedAt(null);
        }

        $entityManager->flush();

        return $this->json([
            'published' => $post->getPublishedAt() !== null,
            'publishedAt' => $post->getPublishedAt()?->format('Y-m-d H:i:s'),
        ]);
    }
}
