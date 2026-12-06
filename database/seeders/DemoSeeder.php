<?php

namespace Syntadox\Docs\Database\Seeders;

use Illuminate\Database\Seeder;
use Syntadox\Docs\Models\DocArea;
use Syntadox\Docs\Models\DocAreaProduct;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocPageTranslation;
use Syntadox\Docs\Models\DocProduct;
use Syntadox\Docs\Models\DocVersion;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $product = DocProduct::create([
            'name' => 'Product A',
            'slug' => 'product-a',
        ]);

        // -----------------------------------------------------
        // Public Documentation
        // -----------------------------------------------------

        $publicArea = DocArea::create([
            'name' => 'Public Documentation',
            'slug' => 'public',
            'sort_order' => 1,
        ]);

        $publicAreaProduct = DocAreaProduct::create([
            'area_id' => $publicArea->id,
            'product_id' => $product->id,
            'sort_order' => 1,
        ]);

        $publicVersion = DocVersion::create([
            'area_product_id' => $publicAreaProduct->id,
            'name' => '1.0',
            'slug' => '1.0',
            'is_current' => true,
            'is_public' => true,
        ]);

        $installation = $this->createPage(
            $publicVersion,
            'installation',
            1
        );

        $this->createTranslation(
            $installation,
            'en',
            'Installation',
            "# Installation\n\nWelcome to the installation documentation for Product A.\n\n## Requirements\n\nBefore installing Product A, make sure your system meets all requirements.\n\n### Operating system\n\nProduct A requires a supported operating system.\n\n### Permissions\n\nThe installation must be performed by a user with sufficient permissions.\n\n## Next steps\n\nContinue with the client installation."
        );

        $this->createTranslation(
            $installation,
            'de',
            'Installation',
            "# Installation\n\nWillkommen bei der Installationsdokumentation von Product A.\n\n## Voraussetzungen\n\nStellen Sie vor der Installation sicher, dass Ihr System alle Voraussetzungen erfüllt.\n\n### Betriebssystem\n\nProduct A benötigt ein unterstütztes Betriebssystem.\n\n### Berechtigungen\n\nDie Installation muss von einem Benutzer mit ausreichenden Berechtigungen durchgeführt werden.\n\n## Nächste Schritte\n\nFahren Sie anschließend mit der Client-Installation fort."
        );

        $requirements = $this->createPage(
            $publicVersion,
            'requirements',
            1,
            $installation
        );

        $this->createTranslation(
            $requirements,
            'en',
            'Requirements',
            "# Requirements\n\nProduct A requires the following components.\n\n## Server\n\nA supported server environment is required.\n\n## Client\n\nThe client requires a current web browser."
        );

        $this->createTranslation(
            $requirements,
            'de',
            'Voraussetzungen',
            "# Voraussetzungen\n\nProduct A benötigt die folgenden Komponenten.\n\n## Server\n\nEine unterstützte Serverumgebung wird benötigt.\n\n## Client\n\nDer Client benötigt einen aktuellen Webbrowser."
        );

        $clientInstallation = $this->createPage(
            $publicVersion,
            'client-installation',
            2,
            $installation
        );

        // Absichtlich nur EN, damit der Fallback getestet werden kann.
        $this->createTranslation(
            $clientInstallation,
            'en',
            'Install client',
            "# Install client\n\nThis page deliberately has no German translation.\n\nIf you open the German documentation, the English version of this page should be displayed.\n\n## Download\n\nDownload the current client installation package.\n\n## Installation\n\nStart the setup and follow the instructions.\n\n## Finish\n\nRestart the application after installation."
        );

        $operation = $this->createPage(
            $publicVersion,
            'operation',
            2
        );

        $this->createTranslation(
            $operation,
            'en',
            'Operation',
            "# Operation\n\nThis section describes the basic operation of Product A.\n\n## Starting the application\n\nStart Product A using the application shortcut.\n\n## Main screen\n\nAfter login, the main screen is displayed."
        );

        $this->createTranslation(
            $operation,
            'de',
            'Bedienung',
            "# Bedienung\n\nDieser Bereich beschreibt die grundlegende Bedienung von Product A.\n\n## Anwendung starten\n\nStarten Sie Product A über die Programmverknüpfung.\n\n## Hauptansicht\n\nNach der Anmeldung wird die Hauptansicht angezeigt."
        );

        $troubleshooting = $this->createPage(
            $publicVersion,
            'troubleshooting',
            3
        );

        $this->createTranslation(
            $troubleshooting,
            'en',
            'Troubleshooting',
            "# Troubleshooting\n\nSolutions for common problems.\n\n## Application does not start\n\nCheck whether all required services are running.\n\n## Login is not possible\n\nCheck the username and password."
        );

        $this->createTranslation(
            $troubleshooting,
            'de',
            'Fehlerbehebung',
            "# Fehlerbehebung\n\nLösungen für häufig auftretende Probleme.\n\n## Anwendung startet nicht\n\nPrüfen Sie, ob alle benötigten Dienste ausgeführt werden.\n\n## Anmeldung nicht möglich\n\nPrüfen Sie Benutzername und Passwort."
        );
    }

    private function createPage(
        DocVersion $version,
        string $key,
        int $sortOrder,
        ?DocPage $parent = null
    ): DocPage {
        return DocPage::create([
            'version_id' => $version->id,
            'parent_id' => $parent?->id,
            'key' => $key,
            'sort_order' => $sortOrder,
        ]);
    }

    private function createTranslation(
        DocPage $page,
        string $locale,
        string $title,
        string $content
    ): DocPageTranslation {
        return DocPageTranslation::create([
            'page_id' => $page->id,
            'locale' => $locale,
            'title' => $title,
            'content' => $content,
            'status' => 'published',
        ]);
    }
}
