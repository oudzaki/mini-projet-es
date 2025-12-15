<?php

namespace App\Service;

use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;

final class ElasticsearchClientFactory
{
    public static function create(string $url): Client
    {
        return ClientBuilder::create()
            ->setHosts([$url])
            ->build();
    }
}
