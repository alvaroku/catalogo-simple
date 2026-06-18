document.querySelectorAll('[data-slider]').forEach((card) => {
  const images = Array.from(card.querySelectorAll('.slider img'));
  const prev = card.querySelector('[data-prev]');
  const next = card.querySelector('[data-next]');
  let current = 0;

  if (images.length === 0 || !prev || !next) {
    return;
  }

  const show = (index) => {
    images[current].classList.remove('active');
    current = (index + images.length) % images.length;
    images[current].classList.add('active');
  };

  prev.addEventListener('click', () => show(current - 1));
  next.addEventListener('click', () => show(current + 1));
});

document.querySelectorAll('[data-image-preview]').forEach((preview) => {
  const form = preview.closest('form');
  const urlField = form?.querySelector('[data-image-urls]');
  const fileField = form?.querySelector('[data-image-files]');
  const baseUrl = preview.dataset.baseUrl || '/';
  let fileUrls = [];

  const resolveUrl = (value) => {
    if (/^(https?:)?\/\//.test(value) || value.startsWith('data:') || value.startsWith('blob:') || value.startsWith('/')) {
      return value;
    }

    return `${baseUrl.replace(/\/$/, '')}/${value.replace(/^\//, '')}`;
  };

  const addImage = (src) => {
    const image = document.createElement('img');
    image.src = src;
    image.alt = 'Vista previa de imagen';
    preview.appendChild(image);
  };

  const refresh = () => {
    const urls = (urlField?.value || '')
      .split(/\r?\n/)
      .map((value) => value.trim())
      .filter(Boolean)
      .map(resolveUrl);

    preview.replaceChildren();
    [...urls, ...fileUrls].forEach(addImage);
  };

  urlField?.addEventListener('input', refresh);
  fileField?.addEventListener('change', () => {
    fileUrls.forEach((url) => URL.revokeObjectURL(url));
    fileUrls = Array.from(fileField.files || [])
      .filter((file) => file.type.startsWith('image/'))
      .map((file) => URL.createObjectURL(file));
    refresh();
  });
});

const authModal = document.querySelector('[data-auth-modal]');

if (authModal) {
  const loginLink = authModal.querySelector('[data-auth-login]');
  const registerLink = authModal.querySelector('[data-auth-register]');
  const closeButton = authModal.querySelector('[data-auth-modal-close]');
  const title = authModal.querySelector('[data-auth-modal-title]');
  const message = authModal.querySelector('[data-auth-modal-message]');

  const copy = {
    cart: {
      title: 'Inicia sesion para ver tu carrito',
      message: 'Tu carrito se guarda en tu cuenta. Inicia sesion o registrate para revisar tus productos.',
    },
    product: {
      title: 'Inicia sesion para agregar al carrito',
      message: 'Puedes entrar con tu cuenta o registrarte. Al terminar, agregaremos este producto automaticamente.',
    },
  };

  const setAuthLinks = (redirect, productId, qty) => {
    const params = new URLSearchParams({
      redirect,
    });

    if (productId) {
      params.set('pending_product_id', productId);
      params.set('pending_qty', qty || '1');
    }

    const url = `login.php?${params.toString()}`;

    loginLink.href = url;
    registerLink.href = `register.php?${params.toString()}`;
  };

  const closeModal = () => {
    authModal.hidden = true;
  };

  document.querySelectorAll('[data-auth-modal-open]').forEach((button) => {
    button.addEventListener('click', () => {
      const form = button.closest('form');
      const qty = form?.querySelector('input[name="qty"]')?.value || '1';
      const redirect = button.dataset.authRedirect || 'catalog.php';
      const modalCopy = button.dataset.authRedirect === 'cart.php' ? copy.cart : copy.product;

      title.textContent = modalCopy.title;
      message.textContent = modalCopy.message;
      setAuthLinks(redirect, button.dataset.productId, qty);
      authModal.hidden = false;
      closeButton?.focus();
    });
  });

  closeButton?.addEventListener('click', closeModal);
  authModal.addEventListener('click', (event) => {
    if (event.target === authModal) {
      closeModal();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !authModal.hidden) {
      closeModal();
    }
  });
}
