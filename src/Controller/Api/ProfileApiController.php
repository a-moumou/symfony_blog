<?php

declare(strict_types=1);

namespace App\Controller\Api;

use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag(name: 'Profil', description: 'Gestion du profil utilisateur')]
#[Route('/api/profile', name: 'api_profile_')]
#[IsGranted('ROLE_USER')]
class ProfileApiController extends AbstractController
{
    #[Route('', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: '/api/profile',
        summary: 'Récupère le profil de l\'utilisateur connecté',
        tags: ['Profil'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Profil de l\'utilisateur',
                content: new OA\JsonContent(ref: new Model(type: 'App\Entity\User'))
            ),
            new OA\Response(
                response: 401,
                description: 'Non authentifié'
            )
        ]
    )]
    public function show(): JsonResponse
    {
        $user = $this->getUser();

        return $this->json([
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'displayName' => $user->getDisplayName(),
            'profilePicture' => $user->getProfilePicture(),
            'roles' => $user->getRoles(),
            'emailVerified' => $user->isEmailVerified(),
            'createdAt' => $user->getCreatedAt()?->format('Y-m-d H:i:s'),
        ]);
    }

    #[Route('', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: '/api/profile',
        summary: 'Met à jour le profil de l\'utilisateur connecté',
        tags: ['Profil'],
        requestBody: new OA\RequestBody(
            description: 'Données du profil',
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'firstName', type: 'string'),
                    new OA\Property(property: 'lastName', type: 'string'),
                    new OA\Property(property: 'password', type: 'string', description: 'Nouveau mot de passe (optionnel)'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Profil mis à jour',
                content: new OA\JsonContent(ref: new Model(type: 'App\Entity\User'))
            ),
            new OA\Response(
                response: 401,
                description: 'Non authentifié'
            )
        ]
    )]
    public function update(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): JsonResponse {
        $user = $this->getUser();
        $data = json_decode($request->getContent(), true);

        if (isset($data['firstName'])) {
            $user->setFirstName($data['firstName']);
        }
        if (isset($data['lastName'])) {
            $user->setLastName($data['lastName']);
        }
        if (isset($data['password']) && !empty($data['password'])) {
            $user->setPassword($passwordHasher->hashPassword($user, $data['password']));
        }

        $entityManager->flush();

        return $this->json([
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'displayName' => $user->getDisplayName(),
            'profilePicture' => $user->getProfilePicture(),
            'roles' => $user->getRoles(),
        ]);
    }
}
