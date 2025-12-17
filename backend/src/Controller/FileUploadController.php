<?php

namespace App\Controller;

use App\Entity\Company;
use App\Entity\File as FileEntity;
use App\Entity\Review;
use App\Entity\Submission;
use App\Service\S3Service;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/api/files')]
class FileUploadController extends AbstractController
{
    public function __construct(
        private S3Service $s3Service,
        private EntityManagerInterface $entityManager
    ) {
    }

    #[Route('/upload', name: 'file_upload', methods: ['POST'])]
    public function upload(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $company = $request->attributes->get('_company');
        if (!$company instanceof Company) {
            return new JsonResponse(['error' => 'Company not found'], Response::HTTP_BAD_REQUEST);
        }

        $uploadedFile = $request->files->get('file');
        if (!$uploadedFile) {
            return new JsonResponse(['error' => 'No file provided'], Response::HTTP_BAD_REQUEST);
        }

        $submissionId = $request->request->get('submissionId');
        $reviewId = $request->request->get('reviewId');
        $type = $request->request->get('type', 'submission');

        $submission = null;
        $review = null;

        if ($submissionId) {
            $submission = $this->entityManager->getRepository(Submission::class)->find($submissionId);
            if (!$submission || $submission->getCompany()->getId() !== $company->getId()) {
                return new JsonResponse(['error' => 'Submission not found'], Response::HTTP_NOT_FOUND);
            }
        }

        if ($reviewId) {
            $review = $this->entityManager->getRepository(Review::class)->find($reviewId);
            if (!$review || $review->getCompany()->getId() !== $company->getId()) {
                return new JsonResponse(['error' => 'Review not found'], Response::HTTP_NOT_FOUND);
            }
        }

        $filename = (string) Uuid::v4() . '.' . $uploadedFile->guessExtension();
        $journalId = $submission?->getJournal()?->getId();

        $s3Path = $this->s3Service->generatePath(
            $company->getId(),
            $journalId,
            $submission?->getId(),
            $review?->getId(),
            $filename
        );

        $fileContent = file_get_contents($uploadedFile->getPathname());
        $this->s3Service->uploadFile($s3Path, $fileContent, $uploadedFile->getMimeType());

        $fileEntity = new FileEntity();
        $fileEntity->setCompany($company);
        $fileEntity->setFilename($filename);
        $fileEntity->setOriginalFilename($uploadedFile->getClientOriginalName());
        $fileEntity->setMimeType($uploadedFile->getMimeType());
        $fileEntity->setSize($uploadedFile->getSize());
        $fileEntity->setS3Key($s3Path);
        $fileEntity->setType($type);

        if ($submission) {
            $fileEntity->setSubmission($submission);
        }

        if ($review) {
            $fileEntity->setReview($review);
        }

        $this->entityManager->persist($fileEntity);
        $this->entityManager->flush();

        return new JsonResponse([
            'id' => $fileEntity->getId(),
            'filename' => $fileEntity->getFilename(),
            'originalFilename' => $fileEntity->getOriginalFilename(),
            'mimeType' => $fileEntity->getMimeType(),
            'size' => $fileEntity->getSize(),
            'url' => $this->s3Service->getFileUrl($s3Path),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}/download', name: 'file_download', methods: ['GET'])]
    public function download(string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $company = $request->attributes->get('_company');
        if (!$company instanceof Company) {
            return new Response('Company not found', Response::HTTP_BAD_REQUEST);
        }

        $fileEntity = $this->entityManager->getRepository(FileEntity::class)->find($id);
        if (!$fileEntity || $fileEntity->getCompany()->getId() !== $company->getId()) {
            return new Response('File not found', Response::HTTP_NOT_FOUND);
        }

        $fileContent = $this->s3Service->downloadFile($fileEntity->getS3Key());

        $response = new Response($fileContent);
        $response->headers->set('Content-Type', $fileEntity->getMimeType());
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $fileEntity->getOriginalFilename() . '"');

        return $response;
    }

    #[Route('/{id}', name: 'file_delete', methods: ['DELETE'])]
    public function delete(string $id, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $company = $request->attributes->get('_company');
        if (!$company instanceof Company) {
            return new JsonResponse(['error' => 'Company not found'], Response::HTTP_BAD_REQUEST);
        }

        $fileEntity = $this->entityManager->getRepository(FileEntity::class)->find($id);
        if (!$fileEntity || $fileEntity->getCompany()->getId() !== $company->getId()) {
            return new JsonResponse(['error' => 'File not found'], Response::HTTP_NOT_FOUND);
        }

        $this->s3Service->deleteFile($fileEntity->getS3Key());
        $this->entityManager->remove($fileEntity);
        $this->entityManager->flush();

        return new JsonResponse(['message' => 'File deleted'], Response::HTTP_OK);
    }
}

