let currentTab = 'estudiantes';

const config = {
    estudiantes: ['nombre', 'email'],
    profesores: ['nombre', 'especialidad'],
    cursos: ['nombre_curso', 'id_profesor'],
    archivos: ['titulo', 'archivo']
};

function switchTab(tab) {
    currentTab = tab;
    document.querySelectorAll('nav button').forEach(b => b.classList.remove('active'));
    
    const activeBtn = document.getElementById(`btn-${tab}`);
    if (activeBtn) activeBtn.classList.add('active');
    
    document.getElementById('title').innerText = `Gestión de ${tab.toUpperCase()}`;
    renderInputs();
    loadData();
}

function renderInputs() {
    const container = document.getElementById('inputs-container');
    container.innerHTML = config[currentTab].map(f => {
        if (f === 'archivo') {
            return `<div class="file-input-wrapper">
                        <label for="file-upload" class="custom-file-upload">💻 Examinar Archivo</label>
                        <input id="file-upload" type="file" name="archivo" required onchange="updateFileName(this)">
                        <span id="file-chosen">Ningún archivo seleccionado</span>
                    </div>`;
        }
        const type = f.includes('id_') ? 'number' : 'text';
        return `<input type="${type}" name="${f}" placeholder="${f.replace('_',' ').toUpperCase()}" required>`;
    }).join('');
}

function updateFileName(input) {
    const fileNameElement = document.getElementById('file-chosen');
    fileNameElement.textContent = input.files.length > 0 ? input.files[0].name : "Ningún archivo seleccionado";
}

async function loadData() {
    const thContainer = document.getElementById('th-container');
    const tbContainer = document.getElementById('tb-container');
    
    try {
        const res = await fetch(`api.php?tabla=${currentTab}`);
        const data = await res.json();
        
        thContainer.innerHTML = '';
        tbContainer.innerHTML = '';

        if (data.error) {
            tbContainer.innerHTML = `<tr><td colspan="5" style="color:red; text-align:center;">${data.error}</td></tr>`;
            return;
        }

        if (data.length === 0) {
            tbContainer.innerHTML = `<tr><td colspan="5" style="text-align:center; padding:20px; color:#666;">No hay registros disponibles.</td></tr>`;
            return;
        }

        const columnas = Object.keys(data[0]);
        columnas.forEach(col => {
            thContainer.innerHTML += `<th>${col.replace('_',' ').toUpperCase()}</th>`;
        });
        thContainer.innerHTML += `<th>ACCIONES</th>`;

        data.forEach(row => {
            let rowHtml = '<tr>';
            columnas.forEach(key => {
                if (key === 'ruta') {
                    rowHtml += `<td><a href="${row[key]}" target="_blank" class="btn-table-download">📥 Ver Documento</a></td>`;
                } else {
                    rowHtml += `<td>${row[key]}</td>`;
                }
            });
            rowHtml += `<td><button class="btn-delete" onclick="deleteItem(${row.id})">Eliminar</button></td>`;
            rowHtml += '</tr>';
            tbContainer.innerHTML += rowHtml;
        });

    } catch (error) {
        tbContainer.innerHTML = `<tr><td colspan="5" style="color:red; text-align:center;">Error de comunicación con el servidor.</td></tr>`;
    }
}

document.getElementById('data-form').onsubmit = async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('tabla', currentTab);
    formData.append('action', 'insertar');
    
    try {
        const res = await fetch('api.php', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.error) {
            alert("❌ " + data.error);
        } else {
            e.target.reset();
            const fileChosen = document.getElementById('file-chosen');
            if (fileChosen) fileChosen.textContent = "Ningún archivo seleccionado";
            loadData(); 
        }
    } catch (error) {
        alert("❌ Ocurrió un error al procesar la solicitud.");
    }
};

async function deleteItem(id) {
    if(!confirm("¿Deseas eliminar este registro de forma permanente?")) return;
    const formData = new FormData();
    formData.append('id', id);
    formData.append('tabla', currentTab);
    formData.append('action', 'eliminar');
    
    try {
        const res = await fetch('api.php', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.error) {
            alert("❌ " + data.error);
        } else {
            loadData();
        }
    } catch (error) {
        alert("❌ Error al eliminar el registro.");
    }
}

function descargarPDF() {
    window.open(`reporte.php?tabla=${currentTab}`, '_blank');
}

window.onload = () => {
    renderInputs();
    loadData();
};