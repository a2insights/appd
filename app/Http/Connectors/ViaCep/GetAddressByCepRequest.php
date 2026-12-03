<?php

namespace App\Http\Connectors\ViaCep;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetAddressByCepRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(protected readonly string $cep) {}

    public function resolveEndpoint(): string
    {
        return "/ws/{$this->cep}/json/";
    }
}
