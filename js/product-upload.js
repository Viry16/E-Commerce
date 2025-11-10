// Product image upload functionality
let uploadedImagesCount = 0;

function triggerFileInput(index) {
    document.getElementById(`productImage${index}`).click();
}

function previewImage(input, index) {
    const preview = document.getElementById(`preview${index}`);
    const file = input.files[0];
    
    if (file) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            // Create image preview with delete button
            const previewContent = document.createElement('div');
            previewContent.className = 'preview-content';
            previewContent.innerHTML = `
                <div class="delete-image" onclick="handleDelete(event, ${index})">
                    <i class="fa fa-trash"></i>
                </div>
                <img src="${e.target.result}" alt="Preview" style="max-width: 100%; max-height: 130px;">
            `;
            
            preview.innerHTML = '';
            preview.appendChild(previewContent);
            
            // If this is a new image (not replacing an existing one)
            if (!preview.hasAttribute('data-has-image')) {
                uploadedImagesCount++;
                preview.setAttribute('data-has-image', 'true');
                preview.closest('.product-image-upload').setAttribute('data-has-image', 'true');
                
                // Show next upload box
                showNextUploadBox();
            }
        }
        
        reader.readAsDataURL(file);
    }
}

function handleDelete(event, index) {
    event.preventDefault();
    event.stopPropagation();
    removeImage(index);
}

function showNextUploadBox() {
    if (uploadedImagesCount < 9) {
        const uploadBoxes = document.querySelectorAll('.product-image-upload');
        const parentCols = document.querySelectorAll('#imageUploadContainer .col-4');
        
        // Show the next box
        if (parentCols[uploadedImagesCount]) {
            parentCols[uploadedImagesCount].style.display = 'block';
            const preview = uploadBoxes[uploadedImagesCount].querySelector('.preview-container');
            preview.innerHTML = `
                <i class="fa fa-plus"></i>
                <div>Add Image (${uploadedImagesCount}/9)</div>
            `;
        }
    }
}

function removeImage(index) {
    const preview = document.getElementById(`preview${index}`);
    const input = document.getElementById(`productImage${index}`);
    const uploadBox = preview.closest('.product-image-upload');
    
    if (preview.hasAttribute('data-has-image')) {
        preview.removeAttribute('data-has-image');
        uploadBox.removeAttribute('data-has-image');
        preview.innerHTML = `
            <i class="fa fa-plus"></i>
            <div>Add Image (${--uploadedImagesCount}/9)</div>
        `;
        input.value = '';
        
        // Reorder the boxes
        reorderUploadBoxes();
    }
}

function reorderUploadBoxes() {
    const uploadBoxes = document.querySelectorAll('.product-image-upload');
    const parentCols = document.querySelectorAll('#imageUploadContainer .col-4');
    
    // First, hide all boxes after the last image
    parentCols.forEach((col, index) => {
        if (index > uploadedImagesCount) {
            col.style.display = 'none';
        }
    });
    
    // Show one empty box after the last image
    if (uploadedImagesCount < 9 && parentCols[uploadedImagesCount]) {
        parentCols[uploadedImagesCount].style.display = 'block';
        const preview = uploadBoxes[uploadedImagesCount].querySelector('.preview-container');
        preview.innerHTML = `
            <i class="fa fa-plus"></i>
            <div>Add Image (${uploadedImagesCount}/9)</div>
        `;
    }
}

// Initialize image upload functionality
document.addEventListener('DOMContentLoaded', function() {
    // Show only the first upload box initially
    const parentCols = document.querySelectorAll('#imageUploadContainer .col-4');
    parentCols.forEach((col, index) => {
        if (index === 0) {
            col.style.display = 'block';
            const preview = col.querySelector('.preview-container');
            preview.innerHTML = `
                <i class="fa fa-plus"></i>
                <div>Add Image (0/9)</div>
            `;
        } else {
            col.style.display = 'none';
        }
    });
}); 