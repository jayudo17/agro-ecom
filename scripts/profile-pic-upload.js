document.addEventListener('DOMContentLoaded', function() {
  // ================================
  // Profile Picture Upload (Settings)
  // ================================
  const profilePic = document.getElementById('profilePic');
  const profilePicInput = document.getElementById('profilePicInput');

  if (profilePic && profilePicInput) {
    profilePic.addEventListener('click', function() {
      profilePicInput.click();
    });

    profilePicInput.addEventListener('change', function(event) {
      const file = event.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
          profilePic.src = e.target.result;
        };
        reader.readAsDataURL(file);
      }
    });
  }

  // ========================================
  // User Dashboard Product Image Upload
  // ========================================
  const productImage = document.getElementById('productImage');
  const productImageInput = document.getElementById('productImageInput');

  if (productImage && productImageInput) {
    productImage.addEventListener('click', function() {
      productImageInput.click();
    });

    productImageInput.addEventListener('change', function(event) {
      const file = event.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
          productImage.src = e.target.result;
        };
        reader.readAsDataURL(file);
      }
    });
  }
});
