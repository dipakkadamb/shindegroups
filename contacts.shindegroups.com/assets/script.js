// --- MODAL & FORM LOGIC ---
const modal = document.getElementById('appModal');
const modalTitle = document.getElementById('modalTitle');
const formAction = document.getElementById('formAction');
const contactId = document.getElementById('contactId');

const fName = document.getElementById('name');
const fCompany = document.getElementById('company');
const fPhone = document.getElementById('phone');
const fEmail = document.getElementById('email');
const fMessage = document.getElementById('message');

function openModal(mode, data = null) {
    if (mode === 'edit' && data) {
        modalTitle.innerText = "Edit Contact";
        formAction.value = "update";
        contactId.value = data.id;
        
        fName.value = data.name;
        fCompany.value = data.company;
        fPhone.value = data.phone;
        fEmail.value = data.email || '';
        fMessage.value = data.message || '';
    } else {
        modalTitle.innerText = "Add New Contact";
        formAction.value = "add";
        contactId.value = "";
        
        fName.value = "";
        fCompany.value = "";
        fPhone.value = "";
        fEmail.value = "";
        fMessage.value = "";
    }
    
    modal.classList.add('active');
}

function closeModal() {
    modal.classList.remove('active');
}

window.onclick = function(event) {
    if (event.target == modal) {
        closeModal();
    }
}

// --- MESSAGE HOVER TOOLTIP LOGIC ---
const tooltip = document.getElementById('tooltip');

function showTooltip(e, element) {
    const msg = element.getAttribute('data-msg');
    
    if (!msg) return;

    tooltip.innerText = msg;
    tooltip.style.display = 'block';
    
    const x = e.clientX;
    const y = e.clientY;
    
    let left = x + 15;
    let top = y + 15;

    // Smart Collision Detection
    if (left + 350 > window.innerWidth) {
        left = x - 365; 
    }
    if (top + tooltip.offsetHeight > window.innerHeight) {
        top = y - tooltip.offsetHeight - 10;
    }

    tooltip.style.left = left + 'px';
    tooltip.style.top = top + 'px';
}

function hideTooltip() {
    tooltip.style.display = 'none';
}