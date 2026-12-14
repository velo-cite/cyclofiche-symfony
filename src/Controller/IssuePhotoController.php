<?php

namespace App\Controller;

use App\Entity\Issue;
use App\Entity\Photo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Ajout de photos (3 maximum) à une cyclofiche par son auteur, avec le jeton reçu à la création.
 */
final class IssuePhotoController extends AbstractController
{
    #[Route('/api/issues/{id}/photos', name: 'api_issue_photo_upload', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function upload(
        Request $request,
        Issue $issue,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
        #[Autowire(param: 'app.photo_dir')] string $photoDir,
    ): JsonResponse {
        if (!$issue->canUploadPhotoWith($request->request->getString('token'))) {
            return $this->json(['error' => 'Jeton invalide ou expiré.'], 403);
        }

        if ($issue->hasReachedPhotoLimit()) {
            return $this->json(['error' => sprintf('%d photos maximum par cyclofiche.', Issue::MAX_PHOTOS)], 422);
        }

        /** @var UploadedFile|null $file */
        $file = $request->files->get('photo');
        $violations = $validator->validate($file, [
            new NotNull(message: 'Aucune photo reçue.'),
            new Image(maxSize: '10M', mimeTypesMessage: 'Le fichier doit être une image.'),
        ]);
        if (count($violations) > 0) {
            return $this->json(['error' => $violations->get(0)->getMessage()], 422);
        }

        $filename = sprintf('%s.%s', bin2hex(random_bytes(16)), $file->guessExtension() ?? 'jpg');
        $file->move($photoDir, $filename);

        $photo = new Photo($issue, $filename);
        $entityManager->persist($photo);
        $entityManager->flush();

        return $this->json(['url' => $photo->getUrl()], 201);
    }
}
