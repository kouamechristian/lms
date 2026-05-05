<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Api\V1;

use App\Domain\Course\Entity\Category;
use App\Domain\Course\Repository\CategoryRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/categories', name: 'categories_')]
final class CategoryController extends AbstractController
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $categories = $this->categoryRepository->findRoots();

        return $this->json(array_map($this->serialize(...), $categories));
    }

    #[Route('/tree', name: 'tree', methods: ['GET'])]
    public function tree(): JsonResponse
    {
        $categories = $this->categoryRepository->findWithCourseCounts();

        return $this->json($categories);
    }

    #[Route('/{slug}', name: 'show', methods: ['GET'])]
    public function show(string $slug): JsonResponse
    {
        $category = $this->categoryRepository->findBySlug($slug);
        if ($category === null) {
            return $this->json(['error' => 'Category not found.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->serialize($category));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request): JsonResponse
    {
        $data   = $request->toArray();
        $parent = null;

        if (!empty($data['parentId'])) {
            $parent = $this->categoryRepository->findById($data['parentId']);
            if ($parent === null) {
                return $this->json(['error' => 'Parent category not found.'], Response::HTTP_NOT_FOUND);
            }
        }

        $category = new Category($data['name'] ?? '', $parent);

        if (!empty($data['description'])) {
            $category->update($data['name'], $data['description'], $data['color'] ?? null, (int) ($data['position'] ?? 0));
        }

        $this->categoryRepository->save($category);

        return $this->json($this->serialize($category), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(string $id, Request $request): JsonResponse
    {
        $category = $this->categoryRepository->findById($id);
        if ($category === null) {
            return $this->json(['error' => 'Category not found.'], Response::HTTP_NOT_FOUND);
        }

        $data = $request->toArray();
        $category->update(
            name: $data['name'] ?? $category->getName(),
            description: $data['description'] ?? $category->getDescription(),
            color: $data['color'] ?? $category->getColor(),
            position: (int) ($data['position'] ?? $category->getPosition()),
        );

        $this->categoryRepository->save($category);

        return $this->json($this->serialize($category));
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(string $id): JsonResponse
    {
        $category = $this->categoryRepository->findById($id);
        if ($category === null) {
            return $this->json(['error' => 'Category not found.'], Response::HTTP_NOT_FOUND);
        }

        $this->categoryRepository->remove($category);

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function serialize(Category $c): array
    {
        return [
            'id'          => $c->getId(),
            'name'        => $c->getName(),
            'slug'        => $c->getSlug(),
            'description' => $c->getDescription(),
            'iconUrl'     => $c->getIconUrl(),
            'color'       => $c->getColor(),
            'position'    => $c->getPosition(),
            'isActive'    => $c->isActive(),
            'parentId'    => $c->getParent()?->getId(),
            'depth'       => $c->getDepth(),
            'coursesCount' => $c->getPublishedCoursesCount(),
            'children'    => $c->getChildren()->map(fn($child) => [
                'id'   => $child->getId(),
                'name' => $child->getName(),
                'slug' => $child->getSlug(),
            ])->toArray(),
        ];
    }
}
