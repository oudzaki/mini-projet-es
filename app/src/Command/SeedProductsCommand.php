<?php

namespace App\Command;

use DateTimeImmutable;
use Elastic\Elasticsearch\Client;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:seed-products',
    description: 'Seed Elasticsearch index "products" with demo documents.'
)]
final class SeedProductsCommand extends Command
{
    private const INDEX = 'products';

    public function __construct(private readonly Client $client)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('count', InputArgument::OPTIONAL, 'How many documents to insert (default: 20)', 20);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = max(1, (int) $input->getArgument('count'));

        $brands = ['Apple', 'Samsung', 'Sony', 'Dell', 'Lenovo', 'Google', 'HP', 'Asus', 'Xiaomi'];
        $categories = ['smartphone', 'laptop', 'audio', 'tablet', 'accessory'];

        // Bulk indexing (faster + clean for demo)
        $bulkBody = [];

        for ($i = 1; $i <= $count; $i++) {
            $id = (string) (1000 + $i);

            $brand = $brands[array_rand($brands)];
            $category = $categories[array_rand($categories)];

            $name = match ($category) {
                'smartphone' => "Phone Model $i",
                'laptop'     => "Laptop Model $i",
                'audio'      => "Headphones Model $i",
                'tablet'     => "Tablet Model $i",
                default      => "Accessory Model $i",
            };

            $doc = [
                'name'      => $name,
                'brand'     => $brand,
                'category'  => $category,
                'price'     => round(mt_rand(99_00, 1999_00) / 100, 2),
                'inStock'   => (bool) random_int(0, 1),
                'createdAt' => (new DateTimeImmutable(sprintf('-%d days', random_int(0, 60))))->format('Y-m-d'),
            ];

            $bulkBody[] = ['index' => ['_index' => self::INDEX, '_id' => $id]];
            $bulkBody[] = $doc;
        }

        $res = $this->client->bulk([
            'body' => $bulkBody,
        ])->asArray();

        $errors = (bool)($res['errors'] ?? false);

        $output->writeln(sprintf('Seed done: inserted=%d, errors=%s', $count, $errors ? 'true' : 'false'));

        if ($errors) {
            $output->writeln('Some items failed. Check bulk response for details.');
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
