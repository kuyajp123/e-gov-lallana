<?php

namespace App\Services\System;

use RuntimeException;

class BarangayProfileDataService
{
    /**
     * @var array<string, mixed>|null
     */
    protected ?array $cachedData = null;

    /**
     * Load the raw barangay profile dataset from resources/data/barangay-profile.json.
     *
     * @return array<string, mixed>
     */
    public function getRawData(): array
    {
        if ($this->cachedData !== null) {
            return $this->cachedData;
        }

        $path = resource_path('data/barangay-profile.json');

        if (! is_file($path)) {
            throw new RuntimeException("Barangay profile data file not found at [{$path}].");
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException("Unable to read barangay profile data file at [{$path}].");
        }

        $decoded = json_decode($contents, true);

        if (! is_array($decoded)) {
            throw new RuntimeException("Invalid JSON structure in barangay profile data file at [{$path}].");
        }

        $this->cachedData = $decoded;

        return $this->cachedData;
    }

    /**
     * Get the structured Barangay & SK officials roster and active appointed workers for the landing page.
     *
     * @return array{
     *     term: string,
     *     demographics: array{
     *         total_population: int
     *     },
     *     punong_barangay: array{name: string, title: string, position: string},
     *     barangay_officials: list<array{name: string, title: string, position: string}>,
     *     sk_officials: list<array{name: string, title: string, position: string}>,
     *     appointed_workers: list<array{key: string, label: string, description: string, count: int}>,
     *     counts: array{
     *         barangay_officials: int,
     *         sk_officials: int,
     *         appointed_workers: int,
     *         total_personnel: int
     *     }
     * }
     */
    public function getLandingData(): array
    {
        $data = $this->getRawData();
        /** @var array<string, mixed> $officials */
        $officials = is_array($data['officials'] ?? null) ? $data['officials'] : [];

        /** @var array<string, string> $punongRaw */
        $punongRaw = is_array($officials['punong_barangay'] ?? null) ? $officials['punong_barangay'] : [];
        $punongBarangay = [
            'name' => (string) ($punongRaw['name'] ?? 'Cecilia M. Decillo'),
            'title' => (string) ($punongRaw['title'] ?? 'Hon. Cecilia M. Decillo'),
            'position' => (string) ($punongRaw['position'] ?? 'Punong Barangay'),
        ];

        $barangayOfficials = [];

        /** @var list<array<string, string>> $kagawads */
        $kagawads = is_array($officials['kagawads'] ?? null) ? $officials['kagawads'] : [];
        foreach ($kagawads as $kagawad) {
            $barangayOfficials[] = [
                'name' => (string) ($kagawad['name'] ?? ''),
                'title' => (string) ($kagawad['title'] ?? ($kagawad['name'] ?? '')),
                'position' => (string) ($kagawad['committee'] ?? ($kagawad['position'] ?? 'Barangay Kagawad')),
            ];
        }

        if (is_array($officials['secretary'] ?? null)) {
            $barangayOfficials[] = [
                'name' => (string) ($officials['secretary']['name'] ?? ''),
                'title' => (string) ($officials['secretary']['title'] ?? ($officials['secretary']['name'] ?? '')),
                'position' => (string) ($officials['secretary']['position'] ?? 'Barangay Secretary'),
            ];
        }

        if (is_array($officials['treasurer'] ?? null)) {
            $barangayOfficials[] = [
                'name' => (string) ($officials['treasurer']['name'] ?? ''),
                'title' => (string) ($officials['treasurer']['title'] ?? ($officials['treasurer']['name'] ?? '')),
                'position' => (string) ($officials['treasurer']['position'] ?? 'Barangay Treasurer'),
            ];
        }

        $skOfficials = [];

        if (is_array($officials['sk_chairperson'] ?? null)) {
            $skOfficials[] = [
                'name' => (string) ($officials['sk_chairperson']['name'] ?? ''),
                'title' => (string) ($officials['sk_chairperson']['title'] ?? ($officials['sk_chairperson']['name'] ?? '')),
                'position' => (string) ($officials['sk_chairperson']['position'] ?? 'SK Chairperson'),
            ];
        }

        /** @var list<array<string, string>> $skKagawads */
        $skKagawads = is_array($officials['sk_kagawads'] ?? null) ? $officials['sk_kagawads'] : [];
        foreach ($skKagawads as $skKagawad) {
            $skOfficials[] = [
                'name' => (string) ($skKagawad['name'] ?? ''),
                'title' => (string) ($skKagawad['title'] ?? ($skKagawad['name'] ?? '')),
                'position' => (string) ($skKagawad['position'] ?? 'SK Kagawad'),
            ];
        }

        if (is_array($officials['sk_secretary'] ?? null)) {
            $skOfficials[] = [
                'name' => (string) ($officials['sk_secretary']['name'] ?? ''),
                'title' => (string) ($officials['sk_secretary']['title'] ?? ($officials['sk_secretary']['name'] ?? '')),
                'position' => (string) ($officials['sk_secretary']['position'] ?? 'SK Secretary'),
            ];
        }

        if (is_array($officials['sk_treasurer'] ?? null)) {
            $skOfficials[] = [
                'name' => (string) ($officials['sk_treasurer']['name'] ?? ''),
                'title' => (string) ($officials['sk_treasurer']['title'] ?? ($officials['sk_treasurer']['name'] ?? '')),
                'position' => (string) ($officials['sk_treasurer']['position'] ?? 'SK Treasurer'),
            ];
        }

        $appointedWorkers = [];
        $appointedWorkersTotal = 0;

        /** @var list<array<string, mixed>> $rawWorkers */
        $rawWorkers = is_array($data['appointed_workers'] ?? null) ? $data['appointed_workers'] : [];
        foreach ($rawWorkers as $worker) {
            $count = (int) ($worker['count'] ?? 0);
            $appointedWorkersTotal += $count;

            $appointedWorkers[] = [
                'key' => (string) ($worker['key'] ?? ''),
                'label' => (string) ($worker['label'] ?? ''),
                'description' => (string) ($worker['description'] ?? ''),
                'count' => $count,
            ];
        }

        /** @var array<string, mixed> $demographicsRaw */
        $demographicsRaw = is_array($data['demographics'] ?? null) ? $data['demographics'] : [];
        $demographics = [
            'total_population' => (int) ($demographicsRaw['total_population'] ?? 0),
        ];

        // Punong Barangay + Kagawads + Secretary + Treasurer
        $barangayOfficialsCount = 1 + count($barangayOfficials);
        $skOfficialsCount = count($skOfficials);

        return [
            'term' => (string) ($data['term'] ?? '2023-2025'),
            'demographics' => $demographics,
            'punong_barangay' => $punongBarangay,
            'barangay_officials' => $barangayOfficials,
            'sk_officials' => $skOfficials,
            'appointed_workers' => $appointedWorkers,
            'counts' => [
                'barangay_officials' => $barangayOfficialsCount,
                'sk_officials' => $skOfficialsCount,
                'appointed_workers' => $appointedWorkersTotal,
                'total_personnel' => $barangayOfficialsCount + $skOfficialsCount + $appointedWorkersTotal,
            ],
        ];
    }

    /**
     * Get the barangay officials roster formatted for official PDF templates and signatories.
     *
     * @return array{
     *     punong_barangay: string,
     *     kagawads: list<string>,
     *     kagawad_items: list<array{name: string, role: string}>,
     *     sk_chairperson: string,
     *     sk_chairperson_name: string,
     *     secretary: string,
     *     treasurer: string
     * }
     */
    public function getPdfOfficials(): array
    {
        $data = $this->getRawData();
        /** @var array<string, mixed> $officials */
        $officials = is_array($data['officials'] ?? null) ? $data['officials'] : [];

        $punongTitle = (string) ($officials['punong_barangay']['title'] ?? 'Hon. Cecilia M. Decillo');
        $skTitle = (string) ($officials['sk_chairperson']['title'] ?? 'Hon. Larah Draize E. Amparo');
        $secretaryName = (string) ($officials['secretary']['name'] ?? 'Marvin B. Panganiban');
        $treasurerName = (string) ($officials['treasurer']['name'] ?? 'Gina A. Gonzales');

        $kagawads = [];
        $kagawadItems = [];

        /** @var list<array<string, string>> $rawKagawads */
        $rawKagawads = is_array($officials['kagawads'] ?? null) ? $officials['kagawads'] : [];
        foreach ($rawKagawads as $kagawad) {
            $title = (string) ($kagawad['title'] ?? ($kagawad['name'] ?? ''));
            $committee = (string) ($kagawad['committee'] ?? ($kagawad['position'] ?? 'Barangay Kagawad'));

            $kagawads[] = "{$title} ({$committee})";
            $kagawadItems[] = [
                'name' => $title,
                'role' => $committee,
            ];
        }

        return [
            'punong_barangay' => strtoupper($punongTitle),
            'kagawads' => $kagawads,
            'kagawad_items' => $kagawadItems,
            'sk_chairperson' => "{$skTitle} (Sanggunian Kabataan)",
            'sk_chairperson_name' => $skTitle,
            'secretary' => strtoupper($secretaryName),
            'treasurer' => strtoupper($treasurerName),
        ];
    }
}
