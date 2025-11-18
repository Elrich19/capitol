<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/api/upload')]
class UploadController extends AbstractController
{
    #[Route('/image', name: 'upload_image', methods: ['POST'])]
    public function uploadImage(Request $request, SluggerInterface $slugger): JsonResponse
    {
        /** @var UploadedFile $file */
        $file = $request->files->get('file');

        if (!$file) {
            return $this->json(['message' => 'No file uploaded'], Response::HTTP_BAD_REQUEST);
        }

        // Validate file type
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedMimeTypes)) {
            return $this->json([
                'message' => 'Invalid file type. Only JPEG, PNG, and WEBP images are allowed.'
            ], Response::HTTP_BAD_REQUEST);
        }

        // Validate file size (max 5MB)
        if ($file->getSize() > 5 * 1024 * 1024) {
            return $this->json([
                'message' => 'File size exceeds 5MB limit.'
            ], Response::HTTP_BAD_REQUEST);
        }

        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $newFilename = $safeFilename.'-'.uniqid().'.'.$file->guessExtension();

        try {
            $uploadsDirectory = $this->getParameter('kernel.project_dir').'/public/uploads/studios';

            // Create directory if it doesn't exist
            if (!is_dir($uploadsDirectory)) {
                mkdir($uploadsDirectory, 0777, true);
            }

            $file->move($uploadsDirectory, $newFilename);

            return $this->json([
                'filename' => $newFilename,
                'url' => '/uploads/studios/' . $newFilename,
                'message' => 'File uploaded successfully'
            ], Response::HTTP_CREATED);
        } catch (FileException $e) {
            return $this->json([
                'message' => 'Failed to upload file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/image/{filename}', name: 'delete_image', methods: ['DELETE'])]
    public function deleteImage(string $filename): JsonResponse
    {
        $uploadsDirectory = $this->getParameter('kernel.project_dir').'/public/uploads/studios';
        $filePath = $uploadsDirectory . '/' . $filename;

        if (!file_exists($filePath)) {
            return $this->json(['message' => 'File not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            unlink($filePath);
            return $this->json(['message' => 'File deleted successfully']);
        } catch (\Exception $e) {
            return $this->json([
                'message' => 'Failed to delete file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
