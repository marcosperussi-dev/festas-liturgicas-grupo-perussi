/* Festas Litúrgicas — Grupo Perussi
   Ao trocar o mês no seletor, envia o formulário automaticamente.
   O texto completo da festa já vem embutido no cartão (o endpoint JSON
   do Vatican News traz o texto junto com a lista), então o botão só
   abre e fecha o dropdown, sem buscar nada de novo. */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.festas-liturgicas-gp .festas-gp-mes-select').forEach(function (select) {
    select.addEventListener('change', function () {
      var form = select.closest('form');
      if (form) form.submit();
    });
  });

  document.querySelectorAll('.festas-liturgicas-gp .festas-gp-expandir').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var card = btn.closest('.festas-gp-card');
      if (!card) return;
      var detalhe = card.querySelector('.festas-gp-detalhe');
      if (!detalhe) return;

      var aberto = !detalhe.hidden;
      detalhe.hidden = aberto;
      btn.setAttribute('aria-expanded', aberto ? 'false' : 'true');
      btn.innerHTML = aberto ? 'Ver texto completo \u25BC' : 'Fechar texto \u25B2';
    });
  });
});
