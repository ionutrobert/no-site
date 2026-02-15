<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class JusticeService
{
    /**
     * Search for lawsuits/litigations on portal.just.ro
     * Documentation: http://portalquery.just.ro/Query.asmx?WSDL
     */
    public function search(string $name, ?string $cui = null): array
    {
        try {
            // PortalJust uses SOAP. We'll send a raw XML request.
            $xml = $this->buildSoapRequest($name, $cui);

            $response = Http::withoutVerifying()
                ->timeout(10)
                ->withHeaders([
                    'Content-Type' => 'text/xml; charset=utf-8',
                    'SOAPAction' => 'http://portalquery.just.ro/CautareDosare',
                ])
                ->send('POST', 'https://portalquery.just.ro/Query.asmx', [
                    'body' => $xml,
                ]);

            if ($response->failed()) {
                return [];
            }

            return $this->parseDosare($response->body());
        } catch (\Exception $e) {
            Log::error("JusticeService Error: " . $e->getMessage());
            return [];
        }
    }

    protected function buildSoapRequest(string $name, ?string $cui): string
    {
        $name = htmlspecialchars($name);
        return <<<XML
<?xml version="1.0" encoding="utf-8"?>
<soap:Envelope xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:xsd="http://www.w3.org/2001/XMLSchema" xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
  <soap:Body>
    <CautareDosare xmlns="http://portalquery.just.ro">
      <numarDosar></numarDosar>
      <obiectDosar></obiectDosar>
      <numeParte>{$name}</numeParte>
      <institutieSursa></institutieSursa>
      <dataStart></dataStart>
      <dataStop></dataStop>
    </CautareDosare>
  </soap:Body>
</soap:Envelope>
XML;
    }

    protected function parseDosare(string $xml): array
    {
        try {
            $cleanXml = str_ireplace(['soap:', 'xmlns:'], '', $xml);
            $sxe = new \SimpleXMLElement($cleanXml);
            $results = [];

            // Navigate to CautareDosareResult
            $dosare = $sxe->xpath('//Dosar');

            foreach ($dosare as $dosar) {
                $results[] = [
                    'numar' => (string) $dosar->numar,
                    'instanta' => (string) $dosar->institutie,
                    'obiect' => (string) $dosar->obiect,
                    'data' => (string) $dosar->data,
                    'stadiu' => (string) $dosar->stadiuProcesual,
                ];
            }

            return $results;
        } catch (\Exception $e) {
            return [];
        }
    }
}
