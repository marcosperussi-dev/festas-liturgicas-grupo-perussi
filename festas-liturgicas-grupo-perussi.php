<?php
/**
 * Plugin Name:       Festas Litúrgicas – Vatican News
 * Plugin URI:        https://grupoperussi.cloud
 * Description:       Exibe as Festas Litúrgicas por mês, com data, nome, imagem e história, direto do Vatican News em português. Sempre abre no mês atual de Brasília (UTC-3), com escolha por mês. Sem banners, sem barra de rádio e sem promoções.
 * Version:           1.0.4
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Grupo Perussi
 * Author URI:        https://grupoperussi.cloud
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       festas-liturgicas-grupo-perussi
 * Domain Path:       /languages
 *
 * Fonte dos dados: Vatican News — https://www.vaticannews.va/pt/feriados-liturgicos.html
 * Não há feed RSS das Festas Litúrgicas, mas a própria página carrega a
 * lista mês a mês por um endpoint JSON do Vatican News
 * (.../feriados-liturgicos.list.month.{mes}.l:50.o:0.s:pdd.js), que já
 * traz data, nome, imagem, introdução E o texto completo de cada festa.
 * Por isso o plugin busca esse JSON (12 meses, 1 vez por semana) e o
 * texto completo abre em dropdown na própria página, sem buscar de novo.
 * A lista fica em cache por 7 dias, pois o calendário é praticamente
 * fixo: a maioria das festas cai sempre na mesma data, todo ano.
 * Atenção: algumas festas são móveis (ligadas à Páscoa — Cinzas, Ramos,
 * Tríduo, Ascensão, Pentecostes, Corpus Christi etc.) e a data delas
 * muda de ano para ano; o plugin mostra a data publicada pelo
 * Vatican News no ano corrente.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FESTAS_GP_VERSION', '1.0.4');
define('FESTAS_GP_LIST_URL', 'https://www.vaticannews.va/pt/feriados-liturgicos.html');
define('FESTAS_GP_JSON_URL', 'https://www.vaticannews.va/content/vaticannews/pt/feriados-liturgicos.list.month.%d.l:50.o:0.s:pdd.js');
define('FESTAS_GP_BASE_URL', 'https://www.vaticannews.va/pt/feriados-liturgicos');
define('FESTAS_GP_TZ', 'America/Sao_Paulo'); // Brasília, UTC-3

function festas_gp_months_pt() {
    return array(
        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
        5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
        9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
    );
}

function festas_gp_month_names_lower() {
    return array(
        'janeiro' => 1, 'fevereiro' => 2, 'março' => 3, 'abril' => 4,
        'maio' => 5, 'junho' => 6, 'julho' => 7, 'agosto' => 8,
        'setembro' => 9, 'outubro' => 10, 'novembro' => 11, 'dezembro' => 12,
    );
}

function festas_gp_current_month_brasilia() {
    try {
        $now = new DateTime('now', new DateTimeZone(FESTAS_GP_TZ));
    } catch (Exception $e) {
        $now = new DateTime('now');
    }
    return (int) $now->format('n');
}

function festas_gp_sanitize_month($raw, $fallback = null) {
    if ($fallback === null) {
        $fallback = festas_gp_current_month_brasilia();
    }
    $m = (int) $raw;
    if ($m < 1 || $m > 12) {
        return $fallback;
    }
    return $m;
}

/* ------------------------------------------------------------------ */
/*  Opções                                                             */
/* ------------------------------------------------------------------ */

function festas_gp_get_options() {
    $defaults = array(
        'cache_dias'     => 7,
        'mostrar_imagem' => 1,
    );
    $saved = get_option('festas_gp_options', array());
    if (!is_array($saved)) {
        $saved = array();
    }
    return wp_parse_args($saved, $defaults);
}

/* ------------------------------------------------------------------ */
/*  Limpeza de HTML                                                    */
/* ------------------------------------------------------------------ */

function festas_gp_clean_html($html) {
    $html = (string) $html;
    if (trim($html) === '') {
        return '';
    }
    $html = preg_replace('#<(script|style|audio|iframe)[^>]*>.*?</\1>#is', '', $html);
    $allowed = array(
        'p' => array(), 'br' => array(), 'strong' => array(), 'b' => array(),
        'em' => array(), 'i' => array(), 'u' => array(), 'span' => array(),
        'a' => array('href' => array(), 'target' => array(), 'rel' => array()),
        'ul' => array(), 'ol' => array(), 'li' => array(),
        'blockquote' => array(), 'h2' => array(), 'h3' => array(), 'h4' => array(),
    );
    $html = wp_kses($html, $allowed);
    $html = preg_replace('#<p>\s*(<br\s*/?>)*\s*</p>#i', '', $html);
    return trim($html);
}

/* ------------------------------------------------------------------ */
/*  Lista de festas — página de origem (um <article> por festa)        */
/* ------------------------------------------------------------------ */

function festas_gp_fallback_list() {
    // Lista do endpoint JSON do Vatican News, conferida em 10/12/2026
    // (40 festas). Usada só se o JSON falhar. Nomes e datas são os do
    // Vatican News — por exemplo, em fevereiro há a Apresentação do
    // Senhor (02) e em novembro a Apresentação de Nossa Senhora (21);
    // em dezembro a lista traz Imaculada (08), Natal (25) e Sagrada
    // Família (27, como mostra a página renderizada).
    $items = array(
        array(1, 1, 'Solenidade de Santa Maria, Mãe de Deus'), array(1, 6, 'Solenidade da Epifania do Senhor'), array(1, 11, 'Festa do Batismo do Senhor'),
        array(2, 2, 'Festa da Apresentação do Senhor'), array(2, 11, 'Nossa Senhora de Lourdes'), array(2, 18, 'Quarta-feira de Cinzas'), array(2, 22, 'Cátedra de São Pedro'),
        array(3, 19, 'São José'), array(3, 25, 'Anunciação do Senhor'), array(3, 29, 'Domingo de Ramos'),
        array(4, 2, 'Quinta-feira Santa'), array(4, 3, 'Sexta-feira Santa'), array(4, 4, 'Sábado Santo'), array(4, 5, 'Domingo da Paixão do Senhor'),
        array(5, 14, 'Ascensão do Senhor'), array(5, 24, 'Pentecostes'), array(5, 25, 'Virgem Maria, Mãe da Igreja'), array(5, 31, 'Santíssima Trindade'), array(5, 31, 'Visitação de Nossa Senhora'),
        array(6, 4, 'Corpus Christi'), array(6, 12, 'Sagrado Coração de Jesus'), array(6, 24, 'Natividade de São João Batista'), array(6, 29, 'São Pedro e São Paulo'),
        array(7, 16, 'Nossa Senhora do Carmo'), array(7, 22, 'Santa Maria Madalena'),
        array(8, 6, 'Transfiguração'), array(8, 15, 'Assunção de Nossa Senhora'), array(8, 29, 'Martírio de São João Batista'),
        array(9, 8, 'Natividade de Nossa Senhora'), array(9, 14, 'Exaltação da Santa Cruz'), array(9, 15, 'Nossa Senhora das Dores'),
        array(10, 7, 'Nossa Senhora do Rosário'),
        array(11, 1, 'Solenidade de Todos os Santos'), array(11, 2, 'Comemoração dos Fiéis Defuntos'), array(11, 9, 'Dedicação da Basílica de São João de Latrão'), array(11, 21, 'Apresentação de Nossa Senhora ao Templo / Nossa Senhora da Saúde'), array(11, 22, 'Solenidade de Cristo Rei do Universo'),
        array(12, 8, 'Imaculada Conceição da Bem-Aventurada Virgem Maria'), array(12, 25, 'Natal de Nosso Senhor'), array(12, 27, 'Sagrada Família de Nazaré'),
    );
    $list = array();
    foreach ($items as $it) {
        $list[] = array(
            'month' => $it[0], 'day' => $it[1], 'name' => $it[2],
            'image' => '', 'intro' => '', 'text' => '', 'url' => FESTAS_GP_LIST_URL,
        );
    }
    return $list;
}

function festas_gp_get_all() {
    $options = festas_gp_get_options();
    $cache_dias = max(1, (int) $options['cache_dias']);
    // Chave v2: as versões 1.0.0/1.0.1 guardavam aqui a lista de reserva,
    // sem imagem, sem introdução e sem texto — essa chave nova força a
    // primeira busca no JSON e descarta aquele cache antigo.
    $key = 'festas_gp_lista_v2';
    $cached = get_transient($key);
    if (is_array($cached) && count($cached) >= 20) {
        return $cached;
    }

    // A página HTML só traz o mês atual. A lista completa vem do
    // endpoint JSON que a própria página usa, um mês por vez, e cada
    // item já traz data, nome, imagem, introdução (subTitle) e o texto
    // completo (text). O ano da data no JSON é fictício (2020) — valem
    // só o mês e o dia, que são os do ano corrente publicado.
    $list = array();
    for ($m = 1; $m <= 12; $m++) {
        $url = sprintf(FESTAS_GP_JSON_URL, $m);
        $response = wp_remote_get($url, array(
            'timeout'    => 15,
            'user-agent' => 'WordPress/Festas-Liturgicas-Grupo-Perussi',
            'headers'    => array('Accept' => 'application/json'),
        ));
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            continue;
        }
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($data)) {
            continue;
        }
        foreach ($data as $k => $item) {
            if ($k === 'totalMatches' || !is_array($item) || empty($item['title'])) {
                continue;
            }
            $parts = explode('-', substr((string) ($item['date'] ?? ''), 0, 10));
            if (count($parts) !== 3) {
                continue;
            }
            $month = (int) $parts[1];
            $day = (int) $parts[2];
            if ($month < 1 || $month > 12 || $day < 1 || $day > 31) {
                continue;
            }
            // Sagrada Família: o JSON traz dia 28, mas a página
            // renderizada do Vatican News mostra "27 dezembro" (o
            // domingo depois do Natal em 2026). Vale o da página.
            if ($month === 12 && strpos((string) ($item['path'] ?? ''), 'sagrada-familia') !== false) {
                $day = 27;
            }
            $path = (string) ($item['path'] ?? '');
            $slug_url = '';
            if ($path !== '') {
                $slug_url = 'https://www.vaticannews.va' . str_replace('/content/vaticannews/pt/', '/pt/', $path) . '.html';
            }
            $image = '';
            if (!empty($item['image'])) {
                $ext = (substr(strtolower($item['image']), -4) === '.png') ? 'png' : 'jpeg';
                $image = 'https://www.vaticannews.va' . $item['image'] . '/_jcr_content/renditions/cq5dam.thumbnail.cropped.750.422.' . $ext;
            }
            $list[] = array(
                'month' => $month,
                'day'   => $day,
                'name'  => trim($item['title']),
                'image' => $image,
                'intro' => festas_gp_clean_html($item['subTitle'] ?? ''),
                'text'  => festas_gp_clean_html($item['text'] ?? ''),
                'url'   => $slug_url !== '' ? $slug_url : FESTAS_GP_LIST_URL,
            );
        }
    }

    if (count($list) >= 20) {
        usort($list, function ($a, $b) {
            if ($a['month'] === $b['month']) {
                return $a['day'] <=> $b['day'];
            }
            return $a['month'] <=> $b['month'];
        });
        set_transient($key, $list, $cache_dias * DAY_IN_SECONDS);
        return $list;
    }

    $fallback = festas_gp_fallback_list();
    set_transient($key, $fallback, DAY_IN_SECONDS);
    return $fallback;
}

function festas_gp_parse_list_html($html) {
    $months = festas_gp_month_names_lower();
    $list = array();
    $seen = array();

    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xpath = new DOMXPath($dom);
    $articles = $xpath->query('//article');

    if ($articles) {
        foreach ($articles as $article) {
            $article_html = $dom->saveHTML($article);
            $text = trim($article->textContent);

            // Data: "8 dezembro" / "25 dezembro".
            if (!preg_match('/(\d{1,2})\s+(janeiro|fevereiro|março|abril|maio|junho|julho|agosto|setembro|outubro|novembro|dezembro)/iu', $text, $dm)) {
                continue;
            }
            $day = (int) $dm[1];
            $month_name = function_exists('mb_strtolower') ? mb_strtolower($dm[2], 'UTF-8') : strtolower($dm[2]);
            if (!isset($months[$month_name])) {
                continue;
            }
            $month = $months[$month_name];

            // Nome: H2 do artigo.
            $name = '';
            $h2s = $xpath->query('.//h2', $article);
            if ($h2s && $h2s->length > 0) {
                $name = trim($h2s->item(0)->textContent);
            }
            if ($name === '') {
                continue;
            }

            // Só artigos de festa: precisam ter "Leia mais" ou imagem de festa.
            $has_leia_mais = stripos($text, 'Leia mais') !== false;
            $has_image = stripos($article_html, 'festivita-liturgiche') !== false;
            if (!$has_leia_mais && !$has_image) {
                continue;
            }

            // Imagem da festa.
            $image = '';
            $imgs = $xpath->query('.//img', $article);
            if ($imgs) {
                foreach ($imgs as $img) {
                    $src = $img->getAttribute('src');
                    if ($src !== '' && stripos($src, 'festivita-liturgiche') !== false) {
                        $image = (strpos($src, 'http') === 0) ? $src : 'https://www.vaticannews.va' . $src;
                        break;
                    }
                }
                if ($image === '' && $imgs->length > 0) {
                    $src = $imgs->item(0)->getAttribute('src');
                    if ($src !== '') {
                        $image = (strpos($src, 'http') === 0) ? $src : 'https://www.vaticannews.va' . $src;
                    }
                }
            }

            // Link "Leia mais" — slug completo da festa, nunca encurtado.
            $url = '';
            $links = $xpath->query('.//a', $article);
            if ($links) {
                foreach ($links as $a) {
                    $t = trim($a->textContent);
                    $href = $a->getAttribute('href');
                    if (stripos($t, 'Leia mais') !== false && strpos($href, '/pt/feriados-liturgicos/') !== false) {
                        $url = (strpos($href, 'http') === 0) ? $href : 'https://www.vaticannews.va' . $href;
                        break;
                    }
                }
                if ($url === '') {
                    foreach ($links as $a) {
                        $href = $a->getAttribute('href');
                        if (strpos($href, '/pt/feriados-liturgicos/') !== false && substr($href, -5) === '.html') {
                            $url = (strpos($href, 'http') === 0) ? $href : 'https://www.vaticannews.va' . $href;
                            break;
                        }
                    }
                }
            }
            if ($url === '') {
                $url = FESTAS_GP_LIST_URL;
            }

            // Introdução: parágrafos do artigo, sem data, sem "Leia mais" e sem compartilhar.
            $intro = '';
            $ps = $xpath->query('.//p', $article);
            if ($ps) {
                $count = 0;
                foreach ($ps as $p) {
                    $t = trim($p->textContent);
                    if ($t === '' || preg_match('/^\d{1,2}\s+(janeiro|fevereiro|março|abril|maio|junho|julho|agosto|setembro|outubro|novembro|dezembro)$/iu', $t)) {
                        continue;
                    }
                    if (stripos($t, 'Leia mais') !== false || stripos($t, 'Ano A') !== false) {
                        continue;
                    }
                    if (strlen($t) < 20) {
                        continue;
                    }
                    $intro .= '<p>' . esc_html($t) . '</p>';
                    $count++;
                    if ($count >= 2) {
                        break;
                    }
                }
            }

            $dedup = $month . '-' . $day . '-' . $name;
            if (isset($seen[$dedup])) {
                continue;
            }
            $seen[$dedup] = true;
            $list[] = array(
                'month' => $month, 'day' => $day, 'name' => $name,
                'image' => $image, 'intro' => festas_gp_clean_html($intro), 'url' => $url,
            );
        }
    }

    usort($list, function ($a, $b) {
        if ($a['month'] === $b['month']) {
            return $a['day'] <=> $b['day'];
        }
        return $a['month'] <=> $b['month'];
    });
    return $list;
}

/* ------------------------------------------------------------------ */
/*  Texto completo de uma festa — página própria                        */
/* ------------------------------------------------------------------ */

function festas_gp_get_festa($url) {
    $key = 'festas_gp_texto_' . md5($url);
    $cached = get_transient($key);
    if (is_array($cached) && !empty($cached['text'])) {
        return $cached;
    }

    $response = wp_remote_get($url, array(
        'timeout'    => 15,
        'user-agent' => 'WordPress/Festas-Liturgicas-Grupo-Perussi',
        'headers'    => array('Accept' => 'text/html'),
    ));
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return null;
    }
    $html = wp_remote_retrieve_body($response);
    if (!$html) {
        return null;
    }

    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xpath = new DOMXPath($dom);

    $title = '';
    $h1s = $xpath->query('//h1');
    if ($h1s) {
        foreach ($h1s as $h1) {
            $t = trim($h1->textContent);
            if ($t !== '') {
                $title = $t;
                break;
            }
        }
    }

    $image = '';
    $imgs = $xpath->query('//main//img | //article//img');
    if ($imgs) {
        foreach ($imgs as $img) {
            $src = $img->getAttribute('src');
            if ($src !== '' && stripos($src, 'festivita-liturgiche') !== false) {
                $image = (strpos($src, 'http') === 0) ? $src : 'https://www.vaticannews.va' . $src;
                break;
            }
        }
    }

    $text = '';
    $ps = $xpath->query('//main//p | //main//h2 | //article//p | //article//h2');
    if (!$ps || $ps->length === 0) {
        $ps = $xpath->query('//p[not(ancestor::footer) and not(ancestor::nav) and not(ancestor::aside)]');
    }
    $excluir = array(
        'sua contribuição', 'ajude-nos', 'copyright', 'dicasterium',
        'ano litúrgico', 'outros eventos na programação',
        'inscreva-se nas nossas newsletters', 'acompanhe a programação',
        'descubra as festas litúrgicas',
    );
    if ($ps) {
        foreach ($ps as $node) {
            $tag = strtolower($node->nodeName);
            $t = trim($node->textContent);
            if ($t === '') {
                continue;
            }
            $lower = function_exists('mb_strtolower') ? mb_strtolower($t, 'UTF-8') : strtolower($t);
            $bad = false;
            foreach ($excluir as $e) {
                if (strpos($lower, $e) !== false) {
                    $bad = true;
                    break;
                }
            }
            if ($bad) {
                continue;
            }
            if ($tag === 'h2') {
                $text .= '<h2>' . esc_html($t) . '</h2>';
            } else {
                if (strlen($t) < 3) {
                    continue;
                }
                $text .= '<p>' . esc_html($t) . '</p>';
            }
        }
    }
    if ($text === '') {
        return null;
    }

    $data = array(
        'title' => $title,
        'url'   => $url,
        'image' => $image,
        'text'  => festas_gp_clean_html($text),
    );
    set_transient($key, $data, 7 * DAY_IN_SECONDS);
    return $data;
}

function festas_gp_clear_cache() {
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_festas_gp_%' OR option_name LIKE '_transient_timeout_festas_gp_%'");
}

/* ------------------------------------------------------------------ */
/*  Assets                                                             */
/* ------------------------------------------------------------------ */

function festas_gp_enqueue_assets() {
    wp_enqueue_style(
        'festas-liturgicas-gp',
        plugins_url('assets/css/style.css', __FILE__),
        array(),
        FESTAS_GP_VERSION
    );
    wp_enqueue_script(
        'festas-liturgicas-gp',
        plugins_url('assets/js/script.js', __FILE__),
        array(),
        FESTAS_GP_VERSION,
        true
    );
    wp_localize_script('festas-liturgicas-gp', 'festasGp', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('festas_gp_texto'),
    ));
}

/* Texto completo via AJAX — abre em dropdown, sem trocar de página. */
function festas_gp_ajax_texto() {
    check_ajax_referer('festas_gp_texto', 'nonce');
    $url = isset($_POST['url']) ? esc_url_raw(wp_unslash($_POST['url'])) : '';
    if ($url === '' || strpos($url, 'https://www.vaticannews.va/pt/feriados-liturgicos/') !== 0) {
        wp_send_json_error(array('message' => 'Festa inválida.'));
    }
    $festa = festas_gp_get_festa($url);
    if (!$festa) {
        wp_send_json_error(array('message' => 'Não foi possível carregar o texto dessa festa.'));
    }
    wp_send_json_success(array(
        'title' => $festa['title'],
        'image' => $festa['image'],
        'text'  => $festa['text'],
        'url'   => $festa['url'],
    ));
}
add_action('wp_ajax_festas_gp_texto', 'festas_gp_ajax_texto');
add_action('wp_ajax_nopriv_festas_gp_texto', 'festas_gp_ajax_texto');

/* ------------------------------------------------------------------ */
/*  Renderização / Shortcode                                           */
/* ------------------------------------------------------------------ */

function festas_gp_render($atts = array()) {
    $options = festas_gp_get_options();
    $atts = shortcode_atts(array(
        'mes'            => '',
        'mostrar_imagem' => $options['mostrar_imagem'] ? 'sim' : 'nao',
        'titulo'         => '', // Sem título por padrão — a página já tem o seu próprio título.
    ), $atts, 'festas_liturgicas');

    $months = festas_gp_months_pt();
    $current_month = festas_gp_current_month_brasilia();

    // Prioridade: ?festa_mes= na URL > atributo mes > mês atual (Brasília).
    $requested_month = '';
    if (isset($_GET['festa_mes'])) {
        $requested_month = sanitize_text_field(wp_unslash($_GET['festa_mes']));
    }
    $selected_month = $requested_month !== '' ? $requested_month : $atts['mes'];
    $selected_month = festas_gp_sanitize_month($selected_month, $current_month);

    $prev_month = $selected_month === 1 ? 12 : $selected_month - 1;
    $next_month = $selected_month === 12 ? 1 : $selected_month + 1;

    festas_gp_enqueue_assets();
    $all = festas_gp_get_all();

    // Festa individual: ?festa=<url completa ou slug>.
    $requested_festa = '';
    if (isset($_GET['festa'])) {
        $requested_festa = sanitize_text_field(wp_unslash($_GET['festa']));
    }

    ob_start();
    ?>
    <div class="festas-liturgicas-gp">
        <?php if (trim($atts['titulo']) !== '') : ?>
            <h2 class="festas-gp-title"><?php echo esc_html($atts['titulo']); ?></h2>
        <?php endif; ?>

        <?php if ($requested_festa !== '') : ?>
            <?php
            $url = $requested_festa;
            if (strpos($url, 'http') !== 0) {
                $url = FESTAS_GP_BASE_URL . '/' . ltrim($requested_festa, '/');
            }
            $festa = festas_gp_get_festa($url);
            // Nome e mês da festa, quando conhecidos na lista.
            $festa_name = '';
            $festa_month = $selected_month;
            foreach ($all as $item) {
                if ($item['url'] === $url || basename($item['url']) === basename($url)) {
                    $festa_name = $item['name'];
                    $festa_month = $item['month'];
                    break;
                }
            }
            ?>
            <p><a class="festas-gp-btn festas-gp-voltar" href="<?php echo esc_url(add_query_arg('festa_mes', $festa_month)); ?>">&larr; Festas de <?php echo esc_html($months[$festa_month]); ?></a></p>
            <?php if (!$festa) : ?>
                <div class="festas-gp-erro">
                    <p>Não foi possível carregar essa festa no momento.</p>
                    <p><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">Ver no Vatican News — Festas Litúrgicas</a></p>
                </div>
            <?php else : ?>
                <article class="festas-gp-festa">
                    <?php if ($atts['mostrar_imagem'] === 'sim' && !empty($festa['image'])) : ?>
                        <figure class="festas-gp-imagem">
                            <img src="<?php echo esc_url($festa['image']); ?>" alt="<?php echo esc_attr($festa['title'] !== '' ? $festa['title'] : $festa_name); ?>" loading="lazy">
                        </figure>
                    <?php endif; ?>
                    <h3 class="festas-gp-nome"><?php echo esc_html($festa['title'] !== '' ? $festa['title'] : $festa_name); ?></h3>
                    <div class="festas-gp-texto"><?php echo $festa['text']; // já filtrado por wp_kses ?></div>
                    <p class="festas-gp-ler-mais"><a href="<?php echo esc_url($festa['url']); ?>" target="_blank" rel="noopener">Ver no Vatican News &rarr;</a></p>
                </article>
            <?php endif; ?>
        <?php else : ?>
            <nav class="festas-gp-nav" aria-label="Escolher o mês">
                <a class="festas-gp-btn festas-gp-prev" href="<?php echo esc_url(add_query_arg('festa_mes', $prev_month)); ?>">&larr; <?php echo esc_html($months[$prev_month]); ?></a>
                <form class="festas-gp-form" method="get" action="<?php echo esc_url(get_permalink()); ?>">
                    <?php
                    foreach ($_GET as $k => $v) {
                        if ($k === 'festa_mes' || $k === 'festa') continue;
                        if (is_string($v)) {
                            echo '<input type="hidden" name="' . esc_attr($k) . '" value="' . esc_attr($v) . '">';
                        }
                    }
                    ?>
                    <label class="festas-gp-label" for="festas-gp-mes">Selecione o mês</label>
                    <select class="festas-gp-mes-select" id="festas-gp-mes" name="festa_mes">
                        <?php foreach ($months as $num => $nome) : ?>
                            <option value="<?php echo esc_attr($num); ?>" <?php selected($selected_month, $num); ?>><?php echo esc_html($nome); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="festas-gp-btn festas-gp-ver" type="submit">Ver</button>
                </form>
                <a class="festas-gp-btn festas-gp-next" href="<?php echo esc_url(add_query_arg('festa_mes', $next_month)); ?>"><?php echo esc_html($months[$next_month]); ?> &rarr;</a>
                <?php if ($selected_month !== $current_month) : ?>
                    <a class="festas-gp-btn festas-gp-hoje-btn" href="<?php echo esc_url(remove_query_arg('festa_mes')); ?>">Voltar para <?php echo esc_html($months[$current_month]); ?></a>
                <?php endif; ?>
            </nav>

            <h3 class="festas-gp-mes-titulo"><?php echo esc_html($months[$selected_month]); ?></h3>

            <?php
            $do_mes = array_filter($all, function ($item) use ($selected_month) {
                return (int) $item['month'] === (int) $selected_month;
            });
            ?>
            <?php if (empty($do_mes)) : ?>
                <div class="festas-gp-erro"><p>Nenhuma festa encontrada para <?php echo esc_html($months[$selected_month]); ?>.</p></div>
            <?php else : ?>
                <div class="festas-gp-lista">
                    <?php foreach ($do_mes as $item) : ?>
                        <article class="festas-gp-card">
                            <div class="festas-gp-data">
                                <span class="festas-gp-dia"><?php echo esc_html($item['day']); ?></span>
                                <span class="festas-gp-mes-nome"><?php echo esc_html($months[$item['month']]); ?></span>
                            </div>
                            <?php if ($atts['mostrar_imagem'] === 'sim' && !empty($item['image'])) : ?>
                                <figure class="festas-gp-card-imagem">
                                    <img src="<?php echo esc_url($item['image']); ?>" alt="<?php echo esc_attr($item['name']); ?>" loading="lazy">
                                </figure>
                            <?php endif; ?>
                            <h4 class="festas-gp-card-nome"><?php echo esc_html($item['name']); ?></h4>
                            <?php if (!empty($item['intro'])) : ?>
                                <div class="festas-gp-intro"><?php echo $item['intro']; ?></div>
                            <?php endif; ?>
                            <p class="festas-gp-ler-mais">
                                <?php if (!empty($item['text'])) : ?>
                                    <button type="button" class="festas-gp-btn festas-gp-expandir" aria-expanded="false">Ver texto completo &#9660;</button>
                                <?php elseif ($item['url'] !== FESTAS_GP_LIST_URL) : ?>
                                    <a href="<?php echo esc_url($item['url']); ?>" target="_blank" rel="noopener">Ver no Vatican News &rarr;</a>
                                <?php else : ?>
                                    <a href="<?php echo esc_url(FESTAS_GP_LIST_URL); ?>" target="_blank" rel="noopener">Ver no Vatican News &rarr;</a>
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($item['text'])) : ?>
                                <div class="festas-gp-detalhe" hidden>
                                    <div class="festas-gp-texto"><?php echo $item['text']; // já filtrado por wp_kses ?></div>
                                    <p><a href="<?php echo esc_url($item['url']); ?>" target="_blank" rel="noopener">Ver no Vatican News &rarr;</a></p>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <footer class="festas-gp-footer">
            <p>Fonte: <a href="<?php echo esc_url(FESTAS_GP_LIST_URL); ?>" target="_blank" rel="noopener">Vatican News — Festas Litúrgicas</a></p>
            <p class="festas-gp-credito">Desenvolvido por <a href="https://grupoperussi.cloud" target="_blank" rel="noopener">Grupo Perussi</a> — grupoperussi.cloud</p>
        </footer>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('festas_liturgicas', 'festas_gp_render');
add_shortcode('festas-liturgicas', 'festas_gp_render');
add_shortcode('feriados_liturgicos', 'festas_gp_render');

/* ------------------------------------------------------------------ */
/*  Widget                                                             */
/* ------------------------------------------------------------------ */

class Festas_GP_Widget extends WP_Widget {
    public function __construct() {
        parent::__construct(
            'festas_gp_widget',
            'Festas Litúrgicas — Grupo Perussi',
            array('description' => 'Exibe as Festas Litúrgicas do mês, do Vatican News.')
        );
    }
    public function widget($args, $instance) {
        echo $args['before_widget'];
        if (!empty($instance['title'])) {
            echo $args['before_title'] . esc_html($instance['title']) . $args['after_title'];
        }
        echo festas_gp_render(array('titulo' => ''));
        echo $args['after_widget'];
    }
    public function form($instance) {
        $title = isset($instance['title']) ? $instance['title'] : 'Festas Litúrgicas';
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>">Título:</label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>"
                name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text"
                value="<?php echo esc_attr($title); ?>">
        </p>
        <?php
    }
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = sanitize_text_field($new_instance['title']);
        return $instance;
    }
}
add_action('widgets_init', function () {
    register_widget('Festas_GP_Widget');
});

/* ------------------------------------------------------------------ */
/*  Página de configurações                                            */
/* ------------------------------------------------------------------ */

add_action('admin_menu', function () {
    add_options_page(
        'Festas Litúrgicas',
        'Festas Litúrgicas',
        'manage_options',
        'festas-liturgicas-gp',
        'festas_gp_settings_page'
    );
});

add_action('admin_init', function () {
    register_setting('festas_gp_options', 'festas_gp_options', array(
        'sanitize_callback' => function ($input) {
            $out = array();
            $out['cache_dias'] = max(1, (int) ($input['cache_dias'] ?? 7));
            $out['mostrar_imagem'] = !empty($input['mostrar_imagem']) ? 1 : 0;
            return $out;
        },
    ));
});

function festas_gp_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    if (isset($_POST['festas_gp_limpar_cache']) && check_admin_referer('festas_gp_limpar_cache')) {
        festas_gp_clear_cache();
        echo '<div class="notice notice-success"><p>Cache das Festas Litúrgicas limpo.</p></div>';
    }
    $options = festas_gp_get_options();
    ?>
    <div class="wrap">
        <h1>Festas Litúrgicas</h1>
        <p>Plugin desenvolvido por <strong><a href="https://grupoperussi.cloud" target="_blank" rel="noopener">Grupo Perussi</a></strong> — grupoperussi.cloud</p>
        <p>Fonte: <a href="https://www.vaticannews.va/pt/feriados-liturgicos.html" target="_blank" rel="noopener">Vatican News — Festas Litúrgicas</a></p>

        <h2>Como usar</h2>
        <p>Crie ou edite uma página e cole o shortcode:</p>
        <p><code>[festas_liturgicas]</code></p>
        <p>Para abrir num mês fixo, use <code>[festas_liturgicas mes="12"]</code> — sem o atributo, sempre abre no mês atual de Brasília (UTC-3).</p>
        <p>Para esconder as imagens: <code>[festas_liturgicas mostrar_imagem="nao"]</code></p>
        <p><strong>Importante:</strong> não há feed RSS das Festas Litúrgicas. O plugin busca a lista no endpoint JSON que a própria página do Vatican News usa, mês a mês — ele já traz data, nome, imagem, introdução e o texto completo de cada festa. A maioria das festas é fixa, mas as festas móveis (Páscoa, Cinzas, Corpus Christi etc.) mudam de data de ano para ano.</p>

        <form method="post" action="options.php">
            <?php settings_fields('festas_gp_options'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="festas_gp_cache">Cache da lista (dias)</label></th>
                    <td><input type="number" id="festas_gp_cache" name="festas_gp_options[cache_dias]" value="<?php echo esc_attr($options['cache_dias']); ?>" min="1" max="30"> <span class="description">A lista muda pouco, por isso fica em cache por vários dias.</span></td>
                </tr>
                <tr>
                    <th scope="row">Mostrar as imagens</th>
                    <td><input type="checkbox" name="festas_gp_options[mostrar_imagem]" value="1" <?php checked($options['mostrar_imagem'], 1); ?>></td>
                </tr>
            </table>
            <?php submit_button('Salvar configurações'); ?>
        </form>

        <form method="post">
            <?php wp_nonce_field('festas_gp_limpar_cache'); ?>
            <p><button type="submit" name="festas_gp_limpar_cache" class="button">Limpar cache agora</button></p>
        </form>
    </div>
    <?php
}

register_deactivation_hook(__FILE__, 'festas_gp_clear_cache');
