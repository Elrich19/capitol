<?php

namespace App\Controller;

use App\Entity\Testimonial;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/testimonials')]
class TestimonialController extends AbstractController
{
    #[Route('', name: 'testimonials_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): JsonResponse
    {
        $testimonials = $em->getRepository(Testimonial::class)->findPublished();

        $data = array_map(function (Testimonial $testimonial) {
            return $this->serializeTestimonial($testimonial);
        }, $testimonials);

        return $this->json($data);
    }

    #[Route('/all', name: 'testimonials_all', methods: ['GET'])]
    public function all(EntityManagerInterface $em): JsonResponse
    {
        $testimonials = $em->getRepository(Testimonial::class)->findAll();

        $data = array_map(function (Testimonial $testimonial) {
            return $this->serializeTestimonial($testimonial);
        }, $testimonials);

        return $this->json($data);
    }

    #[Route('/{id}', name: 'testimonials_show', methods: ['GET'])]
    public function show(int $id, EntityManagerInterface $em): JsonResponse
    {
        $testimonial = $em->getRepository(Testimonial::class)->find($id);

        if (!$testimonial) {
            return $this->json(['message' => 'Testimonial not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->serializeTestimonial($testimonial));
    }

    #[Route('', name: 'testimonials_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        $testimonial = new Testimonial();
        $testimonial->setName($data['name']);
        $testimonial->setRole($data['role'] ?? null);
        $testimonial->setContent($data['content']);
        $testimonial->setRating($data['rating'] ?? 5);
        $testimonial->setAvatar($data['avatar'] ?? null);
        $testimonial->setIsPublished($data['isPublished'] ?? false);

        $errors = $validator->validate($testimonial);

        if (count($errors) > 0) {
            return $this->json(['errors' => (string) $errors], Response::HTTP_BAD_REQUEST);
        }

        $em->persist($testimonial);
        $em->flush();

        return $this->json($this->serializeTestimonial($testimonial), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'testimonials_update', methods: ['PUT', 'PATCH'])]
    public function update(
        int $id,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $testimonial = $em->getRepository(Testimonial::class)->find($id);

        if (!$testimonial) {
            return $this->json(['message' => 'Testimonial not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['name'])) $testimonial->setName($data['name']);
        if (isset($data['role'])) $testimonial->setRole($data['role']);
        if (isset($data['content'])) $testimonial->setContent($data['content']);
        if (isset($data['rating'])) $testimonial->setRating($data['rating']);
        if (isset($data['avatar'])) $testimonial->setAvatar($data['avatar']);
        if (isset($data['isPublished'])) $testimonial->setIsPublished($data['isPublished']);

        $em->flush();

        return $this->json($this->serializeTestimonial($testimonial));
    }

    #[Route('/{id}', name: 'testimonials_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $em): JsonResponse
    {
        $testimonial = $em->getRepository(Testimonial::class)->find($id);

        if (!$testimonial) {
            return $this->json(['message' => 'Testimonial not found'], Response::HTTP_NOT_FOUND);
        }

        $em->remove($testimonial);
        $em->flush();

        return $this->json(['message' => 'Testimonial deleted successfully']);
    }

    private function serializeTestimonial(Testimonial $testimonial): array
    {
        return [
            'id' => $testimonial->getId(),
            'name' => $testimonial->getName(),
            'role' => $testimonial->getRole(),
            'content' => $testimonial->getContent(),
            'rating' => $testimonial->getRating(),
            'avatar' => $testimonial->getAvatar(),
            'isPublished' => $testimonial->isIsPublished(),
            'createdAt' => $testimonial->getCreatedAt()->format('Y-m-d H:i:s'),
        ];
    }
}
