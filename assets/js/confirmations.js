document.addEventListener('DOMContentLoaded', () => {
  document.addEventListener('submit', async (e) => {
    const button = e.submitter;
    if (!button) return;

    const confirmType = button.dataset.confirm;
    if (!confirmType) return;

    e.preventDefault();

    let title, message, confirmText;

    if (confirmType === 'delete') {
      title = '¿Estás seguro?';
      message = button.dataset.confirmMessage || '¿Estás seguro de que deseas eliminar esto?';
      confirmText = 'Sí, eliminar';
    } else if (confirmType === 'add-cart') {
      title = 'Agregar al carrito';
      message = `¿Deseas agregar "${button.dataset.productName}" al carrito?`;
      confirmText = 'Sí, agregar';
    } else if (confirmType === 'send-order') {
      title = 'Enviar pedido';
      message = button.dataset.confirmMessage || '¿Deseas enviar este pedido por correo?';
      confirmText = 'Sí, enviar';
    } else if (confirmType === 'confirm-order') {
      title = 'Confirmar pedido';
      message = button.dataset.confirmMessage || '¿Confirmar este pedido?';
      confirmText = 'Sí, confirmar';
    } else if (confirmType === 'return') {
      title = '¿Devolver pedido?';
      message = button.dataset.confirmMessage || '¿Deseas devolver este pedido?';
      confirmText = 'Sí, devolver';
    }

    if (!title) return;

    const result = await Swal.fire({
      title,
      text: message,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: confirmText,
      cancelButtonText: 'Cancelar',
      confirmButtonColor: '#dc3f8a',
      cancelButtonColor: '#6e6370',
    });

    if (result.isConfirmed) {
      e.target.submit();
    }
  });
});
