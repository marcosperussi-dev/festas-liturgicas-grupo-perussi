=== Festas Litúrgicas – Vatican News ===
Contributors: Grupo Perussi
Tags: festas litúrgicas, calendário litúrgico, solenidades, vatican news
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Exibe as Festas Litúrgicas por mês, com data, nome, imagem e história, direto do Vatican News em português.

== Description ==

O plugin extrai as Festas Litúrgicas da página do Vatican News (https://www.vaticannews.va/pt/feriados-liturgicos.html) e exibe na sua página:

* Festas do mês, ordenadas por dia, com data, nome, imagem e introdução
* Texto completo da festa ao clicar em "Leia mais"
* Seletor de mês (Janeiro a Dezembro), com mês anterior e próximo mês
* Sempre abre no mês atual de Brasília (UTC-3)

A maioria das festas cai sempre na mesma data, todo ano, e por isso a lista fica em cache por 7 dias. Algumas festas são móveis, ligadas à Páscoa (Quarta-feira de Cinzas, Domingo de Ramos, Tríduo, Ascensão, Pentecostes, Corpus Christi etc.), e a data delas muda de ano para ano — o plugin mostra a data publicada pelo Vatican News no ano corrente.

Não há feed RSS das Festas Litúrgicas, mas a própria página carrega a lista por um endpoint JSON do Vatican News, que já traz data, nome, imagem, introdução e o texto completo de cada festa. Banners de doação, barra de rádio, sidebar e botões de compartilhar não são exibidos.

Desenvolvido por **Grupo Perussi — https://grupoperussi.cloud**

== Installation ==

1. No painel do WordPress, vá em Plugins > Adicionar novo > Enviar plugin.
2. Envie o arquivo ZIP e ative o plugin.
3. Crie ou edite uma página e cole o shortcode `[festas_liturgicas]`.
4. Opcional: ajuste as seções em Configurações > Festas Litúrgicas.

== Frequently Asked Questions ==

= Como exibo em uma página? =
Cole `[festas_liturgicas]` no conteúdo da página.

= Como abro num mês fixo? =
`[festas_liturgicas mes="12"]`. Sem o atributo, sempre abre no mês atual de Brasília.

= Como escondo as imagens? =
`[festas_liturgicas mostrar_imagem="nao"]`

= As datas valem para sempre? =
A maioria, sim. As festas móveis mudam de ano para ano, conforme a Páscoa.

== Changelog ==

= 1.0.4 =
* Removido o link "Ver no Vatican News" ao lado do botão "Ver texto completo" — ele continua só no final do texto completo, dentro do dropdown.

= 1.0.3 =
* Correção urgente: a 1.0.2 saiu com a função da lista de reserva duplicada (erro de sintaxe que derrubava o site). Corrigido.

= 1.0.2 =
* Correção do problema do print: a página HTML do Vatican News só traz o mês atual, por isso o plugin caía na lista de reserva, sem imagem, sem introdução e sem texto. Agora o plugin busca o endpoint JSON que a própria página usa (mês a mês), que traz data, nome, imagem, introdução e o texto completo de cada festa — 40 festas no ano. O texto completo já vem embutido no cartão e o dropdown abre na hora, sem buscar de novo. A chave de cache mudou (v2), para descartar o cache antigo da lista de reserva.
* Ajuste na lista: em fevereiro há a Apresentação do Senhor (02) e em novembro a Apresentação de Nossa Senhora (21); em dezembro a lista do Vatican News traz Imaculada (08), Natal (25) e Sagrada Família (27).

= 1.0.1 =
* O texto completo da festa agora abre em dropdown na própria página, sem abrir outra página: basta clicar em "Ver texto completo" no cartão da festa. O texto é buscado só quando clicado.
* Removido o texto do rodapé sobre festas fixas e móveis.

= 1.0.0 =
* Primeira versão: shortcode, widget, seletor de mês (Brasília UTC-3), lista por mês com imagem e introdução, texto completo da festa, cache e página de configurações.
