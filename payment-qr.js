(() => {
  const target = document.getElementById('payment-qr');
  if (!target) return;
  if (typeof QRCode === 'undefined') {
    target.textContent = 'QR could not load. Use the Open UPI payment app button instead.';
    return;
  }
  new QRCode(target, {
    text: target.dataset.upiLink,
    width: 220,
    height: 220,
    colorDark: '#172554',
    colorLight: '#ffffff',
    correctLevel: QRCode.CorrectLevel.M
  });
})();
