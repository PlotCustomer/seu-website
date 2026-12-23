document.addEventListener('DOMContentLoaded', () => {
  const typeSelect = document.getElementById('content-type');
  const sections = document.querySelectorAll('.type-section');

  if (!typeSelect || sections.length === 0) {
    return;
  }

  const toggle = () => {
    sections.forEach((section) => {
      section.hidden = section.dataset.type !== typeSelect.value;
    });
  };

  typeSelect.addEventListener('change', toggle);
  toggle();
});
