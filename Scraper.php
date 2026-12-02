<?php

namespace Scraper;

use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpClient\NativeHttpClient;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;


class Scraper
{
    /** @var string $url */
    protected $url;

    /** @var Crawler $crawler */
    protected $crawler;

    /** @var NativeHttpClient $http */
    protected $http;

    /** @var string $html */
    protected $html;

    /**
     * Scraper constructor.
     *
     * @return Scraper
     */
    public function __construct()
    {
        $this->http = new NativeHttpClient([
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/118.0.0.0 Safari/537.36',
                'Referer' => 'https://www.google.com'
            ]
        ]);
    }

    /**
     * @return Crawler
     */
    public function getCrawler()
    {
        return $this->crawler;
    }

    /**
     * @return string
     */
    public function getHTML()
    {
        return $this->html;
    }

    /**
     * @param string $url
     * @param string $method
     * @return Scraper
     * @throws ClientExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ServerExceptionInterface
     * @throws TransportExceptionInterface
     */
    public function get($url, $method = 'GET')
    {
        $this->url = $url;

        try {
            $response = $this->http->request($method, $url);
            $this->html = $response->getContent();
        } catch (\Exception $exception) {
            $this->html = file_get_contents($url);
        }

        $this->crawler($this->html);

        return $this;
    }

    /**
     * @param string $html
     * @return Scraper
     */
    protected function crawler($html)
    {
        $this->crawler = new Crawler($html);

        return $this;
    }

    public function getUrl()
    {
        return $this->url;
    }
}
