/* MODAL DE CONFIRMAÇÃO — PAINEL ADMIN
   Substitui os alert()/confirm() nativos por um modal estilizado.
   Uso: coloque um botão com data-open-modal e o id do formulário em data-form.
   Ex.: <button data-open-modal data-form="form-excluir">Excluir</button>
   O formulário deve existir na página com o id indicado.
*/
document.addEventListener('DOMContentLoaded', function () {

    var modal = document.getElementById('adminConfirmModal');
    var modalFormInput = null;

    if (!modal) return;

    var modalForm = modal.querySelector('#modal-form-id');
    var btnClose = modal.querySelector('#modal-cancel');
    var btnConfirm = modal.querySelector('#modal-confirm');

    // Função para abrir o modal
    function abrirModal(formId, titulo, descricao) {
        modalForm.value = formId || '';
        var t = modal.querySelector('.admin-modal-titulo');
        var d = modal.querySelector('.admin-modal-descricao');
        if (t && titulo) t.textContent = titulo;
        if (d && descricao) d.textContent = descricao;
        modal.classList.add('active');
    }

    function fecharModal() {
        modal.classList.remove('active');
    }

    // Qualquer botão com data-open-modal abre o modal
    var abridores = modal.dataset.abridores
        ? document.querySelectorAll(modal.dataset.abridores)
        : document.querySelectorAll('[data-open-modal]');
    abridores.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var formId = btn.getAttribute('data-form');
            var titulo = btn.getAttribute('data-titulo') || 'Confirmar ação';
            var desc = btn.getAttribute('data-descricao') || '';
            abrirModal(formId, titulo, desc);
        });
    });

    // Confirmar no modal => submete o formulário alvo
    if (btnConfirm) {
        btnConfirm.addEventListener('click', function () {
            var form = document.getElementById(modalForm.value);
            if (form) {
                form.submit();
            } else {
                fecharModal();
            }
        });
    }

    // Cancelar / fechar
    if (btnClose) btnClose.addEventListener('click', fecharModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) fecharModal();
    });

    // Esc para fechar
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') fecharModal();
    });
});