# No-Site Lead Intelligence Platform 🚀

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel)](https://laravel.com)
[![Livewire](https://img.shields.io/badge/Livewire-4.x-4e56a6?style=for-the-badge&logo=livewire)](https://livewire.laravel.com)
[![Status](https://img.shields.io/badge/Status-Work_In_Progress-orange?style=for-the-badge)](https://github.com)

**No-Site** is a specialized B2B lead generation and intelligence tool designed to identify high-potential Romanian firms that lack a digital presence. By aggregating real-time data from multiple institutional and private mirrors, the platform provides deep insights into a company's financial health, legal standing, and contact availability—allowing sales teams to perform high-fidelity cold calling.

![Platform Dashboard](./public/Screenshots/Screenshot%202026-02-15%20203604.png)

---

## 🏗️ Technical Architecture

The platform operates on a multi-stage **Intelligence Enrichment Pipeline**. When a company is searched or indexed, the backend triggers a series of asynchronous scraping and API jobs:

1.  **Discovery Layer**: Searches local ONRC snapshots & external mirrors to find basic identifiers (CUI, RegCom).
2.  **Identity Resolution**: Cross-references fragmented data across sources (Targetare, Listafirme, Gov.ro) to deduplicate records based on normalized naming and unique IDs.
3.  **Financial Intelligence**: Reconstructs an 8-year financial history including turnover, profit, staff counts, debt, and assets.
4.  **Legal Dossier**: Scours the Romanian Justice Portal mirrors for court records and institutional status updates.
5.  **Contact Recovery**: Performs deep-web scans to find emails, phone numbers, and unmasked administrator identities hidden in background data states.

---

## 🛠️ Tech Stack

- **Framework**: [Laravel 12+](https://laravel.com)
- **Frontend**: [Livewire 4](https://livewire.laravel.com) & [Alpine.js](https://alpinejs.dev)
- **Styling**: [Tailwind CSS](https://tailwindcss.com) (Modern Glassmorphism Design)
- **Scraping Engine**: [Symfony DomCrawler](https://symfony.com/doc/current/components/dom_crawler.html) & Guzzle
- **Database**: SQLite/MySQL/PostgreSQL compatible

---

## 🚀 Installation & Setup

### Prerequisites

- PHP 8.2 or higher
- Composer
- Node.js & NPM

### Step-by-Step

1.  **Clone the repository**:

    ```bash
    git clone https://github.com/your-username/no-site.git
    cd no-site
    ```

2.  **Install dependencies**:

    ```bash
    composer install
    npm install
    ```

3.  **Environment Configuration**:

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

4.  **Run Database Migrations**:

    ```bash
    php artisan migrate
    ```

5.  **Compile Assets & Start Dev Server**:

    ```bash
    # Terminal 1 - For Frontend Assets
    npm run dev

    # Terminal 2 - For PHP Server
    php artisan serve
    ```

---

## 🚧 Roadmap & Work In Progress

- [ ] Integration with Google Maps for location-based clustering.
- [ ] Automated PDF intelligence report generation for lead sharing.
- [ ] Export leads to CSV/Excel for CRM integration.
- [ ] Advanced AI-driven cold-calling scripts based on CAEN activity sectors.

---

## ⚖️ Disclaimer

_This project is for educational and internal intelligence purposes. Ensure compliance with GDPR and local data scraping regulations when using institutional mirrors._
