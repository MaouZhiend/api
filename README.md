# Komik Scraper
My manga/manhwa/manhua web scraper project.

### System Requirements
- PHP >= 7.2
- mbstring extension

### Installation
```console
foo@bar:~$ git clone https://github.com/mxsgx/komik-scraper
foo@bar:~$ cd komik-scraper
foo@bar:~$ composer install --no-dev
foo@bar:~$ php -S 127.0.0.1:3000 -t .
```

### Usage
```text
http://127.0.0.1:3000/?url=<url>
```

### CORS
The API allows browser requests from `https://sektedoujin.cc`. To allow another
site, add its exact origin to the `$allowedOrigins` list in `index.php` and
deploy the change to the API server.

### Output
```json
{
  "title": "[title] Chapter [number]",
  "chapter": "[number]",
  "images": [
    "http://example.com/image.jpg"
  ],
  "download": "[url|null]"
}
```
 
### Supported URLs List
- bacakomik.co
- bacamanga.cc
- bacamanhua.com
- doujindesu.info
- kiryuu.co
- kittydesu.com
- komikdex.com
- komikav.com
- komikcast.com
- komikgue.com
- komikid.com
- komikindo.com
- komiku.co.id
- komikmama.net
- komikmanga.com
- komikstation.com
- maid.my.id
- mangatoon.mobi
- mangasusu.mobi
- manhwahentai.me
- manhwaslime.blogspot.com
- ngomik.in

### License
This project under MIT license.
