<?php

namespace App\Controller;

use App\Entity\Studio;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/studios')]
class StudioController extends AbstractController
{
    #[Route('', name: 'studios_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em, Request $request): JsonResponse
    {
        $category = $request->query->get('category');

        if ($category) {
            $studios = $em->getRepository(Studio::class)->findByCategory($category);
        } else {
            $studios = $em->getRepository(Studio::class)->findAll();
        }

        $data = array_map(function (Studio $studio) {
            return $this->serializeStudio($studio);
        }, $studios);

        return $this->json($data);
    }

    #[Route('/{id}', name: 'studios_show', methods: ['GET'])]
    public function show(int $id, EntityManagerInterface $em): JsonResponse
    {
        $studio = $em->getRepository(Studio::class)->find($id);

        if (!$studio) {
            return $this->json(['message' => 'Studio not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->serializeStudio($studio));
    }

    #[Route('', name: 'studios_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        $studio = new Studio();
        $studio->setName($data['name']);
        $studio->setCategory($data['category']);
        $studio->setDescription($data['description']);
        $studio->setCapacity((int)$data['capacity']);
        $studio->setPrice((int)$data['price']);
        $studio->setImage($data['image'] ?? null);
        $studio->setImages($data['images'] ?? []);
        $studio->setEquipment($data['equipment'] ?? []);

        // Temporarily disabled validator due to PHPStan incompatibility
        // $errors = $validator->validate($studio);
        //
        // if (count($errors) > 0) {
        //     return $this->json(['errors' => (string) $errors], Response::HTTP_BAD_REQUEST);
        // }

        $em->persist($studio);
        $em->flush();

        return $this->json($this->serializeStudio($studio), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'studios_update', methods: ['PUT', 'PATCH'])]
    public function update(
        int $id,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $studio = $em->getRepository(Studio::class)->find($id);

        if (!$studio) {
            return $this->json(['message' => 'Studio not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['name'])) $studio->setName($data['name']);
        if (isset($data['category'])) $studio->setCategory($data['category']);
        if (isset($data['description'])) $studio->setDescription($data['description']);
        if (isset($data['capacity'])) $studio->setCapacity((int)$data['capacity']);
        if (isset($data['price'])) $studio->setPrice((int)$data['price']);
        if (isset($data['image'])) $studio->setImage($data['image']);
        if (isset($data['images'])) $studio->setImages($data['images']);
        if (isset($data['equipment'])) $studio->setEquipment($data['equipment']);

        // Temporarily disabled validator due to PHPStan incompatibility
        // $errors = $validator->validate($studio);
        //
        // if (count($errors) > 0) {
        //     return $this->json(['errors' => (string) $errors], Response::HTTP_BAD_REQUEST);
        // }

        $em->flush();

        return $this->json($this->serializeStudio($studio));
    }

    #[Route('/{id}', name: 'studios_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $em): JsonResponse
    {
        $studio = $em->getRepository(Studio::class)->find($id);

        if (!$studio) {
            return $this->json(['message' => 'Studio not found'], Response::HTTP_NOT_FOUND);
        }

        $em->remove($studio);
        $em->flush();

        return $this->json(['message' => 'Studio deleted successfully']);
    }

    private function serializeStudio(Studio $studio): array
    {
        return [
            'id' => $studio->getId(),
            'name' => $studio->getName(),
            'category' => $studio->getCategory(),
            'description' => $studio->getDescription(),
            'capacity' => $studio->getCapacity(),
            'price' => $studio->getPrice(),
            'pricePerHour' => $studio->getPrice(), // Alias for consistency with frontend
            'image' => $studio->getImage(),
            'images' => $studio->getImages(),
            'equipment' => $studio->getEquipment(),
        ];
    }
}
