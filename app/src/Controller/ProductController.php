<?php

namespace App\Controller;

use Elastic\Elasticsearch\Client;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController extends AbstractController
{
    private const INDEX = 'products';

    public function __construct(private readonly Client $client) {}

    #[Route('/products', name: 'product_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = $this->getJsonBody($request);

        $id = $data['id'] ?? null; // optionnel
        unset($data['id']);

        $params = [
            'index' => self::INDEX,
            'id'    => $id,
            'body'  => $data,
        ];

        $res = $this->client->index($params)->asArray();

        return $this->jsonResponse(['result' => $res['result'] ?? 'created', 'id' => $res['_id'] ?? $id], 201);
    }

    #[Route('/products/{id}', name: 'product_get', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function getOne(string $id): JsonResponse
    {
        try {
            $res = $this->client->get(['index' => self::INDEX, 'id' => $id])->asArray();
            return $this->jsonResponse([
                'id' => $res['_id'] ?? $id,
                'source' => $res['_source'] ?? null
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['message' => 'Not found'], 404);
        }
    }

    #[Route('/products/{id}', name: 'product_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $data = $this->getJsonBody($request);

        $res = $this->client->update([
            'index' => self::INDEX,
            'id'    => $id,
            'body'  => ['doc' => $data],
        ])->asArray();

        return $this->jsonResponse(['result' => $res['result'] ?? 'updated', 'id' => $id]);
    }

    #[Route('/products/{id}', name: 'product_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        try {
            $res = $this->client->delete(['index' => self::INDEX, 'id' => $id])->asArray();
            return $this->jsonResponse(['result' => $res['result'] ?? 'deleted', 'id' => $id]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['message' => 'Not found'], 404);
        }
    }

    #[Route('/products/search', name: 'product_search', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query->get('q', ''));
        $brand = $request->query->get('brand');     // ex: Apple
        $category = $request->query->get('category'); // ex: smartphone

        $must = [];
        $filter = [];

        if ($q !== '') {
            $must[] = [
                'multi_match' => [
                    'query'  => $q,
                    'fields' => ['name'],
                ]
            ];
        }

        if ($brand) {
            $filter[] = ['term' => ['brand' => $brand]];
        }
        if ($category) {
            $filter[] = ['term' => ['category' => $category]];
        }

        $query = ['match_all' => (object)[]];
        if ($must || $filter) {
            $query = [
                'bool' => [
                    'must'   => $must ?: [['match_all' => (object)[]]],
                    'filter' => $filter
                ]
            ];
        }

        $res = $this->client->search([
            'index' => self::INDEX,
            'body'  => [
                'query' => $query,
                'size'  => 20,
            ],
        ])->asArray();

        $hits = $res['hits']['hits'] ?? [];
        $out = array_map(fn($h) => [
            'id' => $h['_id'] ?? null,
            'score' => $h['_score'] ?? null,
            'source' => $h['_source'] ?? null,
        ], $hits);

        return $this->jsonResponse(['total' => $res['hits']['total']['value'] ?? 0, 'items' => $out]);
    }

    private function getJsonBody(Request $request): array
    {
        $payload = $request->getContent();
        $data = json_decode($payload, true);
        return is_array($data) ? $data : [];
    }

    private function jsonResponse(array $data, int $status = 200): JsonResponse
    {
        return new JsonResponse($data, $status, ['Content-Type' => 'application/json']);
    }

	 #[Route('/products/seed', name: 'product_seed', methods: ['POST'])]
	 public function seed(): JsonResponse
	 {
		$items = [
			['id' => '101', 'name' => 'Sony WH-1000XM5', 'brand' => 'Sony', 'category' => 'audio', 'price' => 399, 'inStock' => true, 'createdAt' => '2025-12-10'],
			['id' => '102', 'name' => 'Dell XPS 13', 'brand' => 'Dell', 'category' => 'laptop', 'price' => 1199, 'inStock' => true, 'createdAt' => '2025-12-08'],
			['id' => '103', 'name' => 'iPad Air', 'brand' => 'Apple', 'category' => 'tablet', 'price' => 699, 'inStock' => false, 'createdAt' => '2025-11-30'],
			['id' => '104', 'name' => 'Pixel 9', 'brand' => 'Google', 'category' => 'smartphone', 'price' => 899, 'inStock' => true, 'createdAt' => '2025-12-01'],
			['id' => '105', 'name' => 'Lenovo ThinkPad X1', 'brand' => 'Lenovo', 'category' => 'laptop', 'price' => 1599, 'inStock' => true, 'createdAt' => '2025-11-22']
		];

		foreach ($items as $p) {
			$id = $p['id'];
			unset($p['id']);

			$this->client->index([
					'index' => self::INDEX,
					'id'    => $id,
					'body'  => $p,
			]);
		}

		return $this->jsonResponse(['seeded' => count($items)]);
	 }

}
