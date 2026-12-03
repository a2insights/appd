<?php

use App\Http\Connectors\ViaCep\GetAddressByCepRequest;
use App\Http\Connectors\ViaCepConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

uses(Tests\TestCase::class);

test('ViaCEP connector retrieves an address using the registered connector', function () {
    $connector = app(ViaCepConnector::class);
    $mockClient = new MockClient([
        MockResponse::make([
            'cep' => '01001-000',
            'logradouro' => 'Praça da Sé',
            'bairro' => 'Sé',
            'localidade' => 'São Paulo',
            'uf' => 'SP',
        ]),
    ]);

    $response = $connector->send(new GetAddressByCepRequest('01001000'), $mockClient);

    expect(app(ViaCepConnector::class))->toBe($connector)
        ->and($connector->resolveBaseUrl())->toBe('https://viacep.com.br')
        ->and((new GetAddressByCepRequest('01001000'))->resolveEndpoint())->toBe('/ws/01001000/json/')
        ->and($response->array())->toMatchArray([
            'logradouro' => 'Praça da Sé',
            'bairro' => 'Sé',
            'localidade' => 'São Paulo',
            'uf' => 'SP',
        ]);
});
