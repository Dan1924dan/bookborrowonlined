// js/app.js

// show modal and load books
async function openBooks(category) {
    document.getElementById('modalTitle').textContent = category;
    const tbody = document.getElementById('booksTableBody');
    tbody.innerHTML = '<tr><td colspan="10" class="text-center text-muted">Loading...</td></tr>';

    try {
        const res = await fetch('load_books.php?category=' + encodeURIComponent(category), {credentials:'same-origin'});
        const data = await res.json();
        if (!data.success) {
            tbody.innerHTML = `<tr><td colspan="10" class="text-center text-danger">${escapeHtml(data.message||'Error')}</td></tr>`;
            return;
        }

        const books = data.books;
        if (books.length === 0) {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center text-warning">No books found in this category.</td></tr>';
        } else {
            tbody.innerHTML = books.map(b => {
                const id = b.id;
                const title = escapeHtml(b.title);
                const author = escapeHtml(b.author);
                const year = escapeHtml(b.year || '');
                const status = escapeHtml(b.status || 'Available');
                const borrowed_by = escapeHtml(b.borrowed_by || '');
                const added_by = escapeHtml(b.added_by || '');
                return `<tr>
                    <td>${id}</td>
                    <td>${title}</td>
                    <td>${author}</td>
                    <td>${year}</td>
                    <td>${status === 'Borrowed' ? "<span class='badge bg-danger'>Not Available</span>" : "<span class='badge bg-success'>Available</span>"}</td>
                    <td>${borrowed_by || '-'}</td>
                    <td>${b.borrowed_date || ''}</td>
                    <td>${b.returned_date || ''}</td>
                    <td>${added_by}</td>
                    <td class="text-center">
                        ${status !== 'Borrowed' ? `<button class="btn btn-sm btn-primary w-100 mb-1" onclick="borrowBookAjax('${encodeURIComponent(category)}',${id})">Borrow</button>` : 
                            (borrowed_by === window.currentUser ? `<button class="btn btn-sm btn-info w-100 mb-1" onclick="downloadQRCode('${encodeURIComponent(category)}',${id})">Download QR</button>` : `<span class="badge bg-secondary w-100 p-2">Borrowed</span>`)
                        }
                        <button class="btn btn-sm btn-warning w-100 mt-1" onclick="openEditModal('${encodeURIComponent(category)}',${id})">Edit</button>
                        <button class="btn btn-sm btn-danger w-100 mt-1" onclick="deleteBook('${encodeURIComponent(category)}',${id})">Delete</button>
                    </td>
                </tr>`;
            }).join('');
        }
    } catch (e) {
        console.error(e);
        tbody.innerHTML = '<tr><td colspan="10" class="text-center text-danger">Network error</td></tr>';
    }

    const modalEl = document.getElementById('booksModal');
    const bs = new bootstrap.Modal(modalEl);
    bs.show();
}

function escapeHtml(s){ if(s==null) return ''; return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }

async function borrowBookAjax(categoryEnc, id) {
    const category = decodeURIComponent(categoryEnc);
    if (!confirm('Borrow this book?')) return;
    const form = new FormData();
    form.append('action','borrow');
    form.append('category', category);
    form.append('id', id);

    const res = await fetch('categories-actions.php', { method:'POST', body: form, credentials: 'same-origin' });
    const data = await res.json();
    if (data.success) {
        alert('Borrowed. QR: ' + data.qrcode);
        openBooks(category); // refresh list
    } else alert(data.message || 'Failed to borrow');
}

async function returnViaQr(qrData) {
    const form = new FormData();
    form.append('action','return_via_qr');
    form.append('qr_data', qrData);

    const res = await fetch('categories-actions.php', { method:'POST', body: form, credentials:'same-origin' });
    const data = await res.json();
    if (data.success) {
        alert('Returned: ' + data.returned_date);
    } else alert(data.message || 'Return failed');
}

async function deleteBook(categoryEnc, id) {
    const category = decodeURIComponent(categoryEnc);
    if (!confirm('Delete this book?')) return;
    const form = new FormData();
    form.append('action','delete');
    form.append('category', category);
    form.append('id', id);

    const res = await fetch('categories-actions.php', { method:'POST', body: form, credentials:'same-origin' });
    const data = await res.json();
    if (data.success) {
        alert('Deleted');
        openBooks(category);
    } else alert(data.message || 'Delete failed');
}

function openEditModal(categoryEnc, id) {
    const category = decodeURIComponent(categoryEnc);
    // Load the row data from server to prefill (or from DOM if you stored it)
    fetch('load_books.php?category=' + encodeURIComponent(category), {credentials:'same-origin'})
        .then(r => r.json()).then(data => {
            if (!data.success) { alert(data.message || 'Error'); return; }
            const book = data.books.find(b => parseInt(b.id) === parseInt(id));
            if (!book) { alert('Book not found'); return; }
            // fill modal form
            document.getElementById('edit_category').value = category;
            document.getElementById('edit_book_id').value = book.id;
            document.getElementById('edit_title').value = book.title;
            document.getElementById('edit_author').value = book.author;
            document.getElementById('edit_year').value = book.year;
            const modal = new bootstrap.Modal(document.getElementById('editModal'));
            modal.show();
        });
}

document.getElementById('editForm')?.addEventListener('submit', async function(e){
    e.preventDefault();
    const form = new FormData(this);
    form.append('action','edit');
    const res = await fetch('categories-actions.php', { method:'POST', body: form, credentials:'same-origin' });
    const data = await res.json();
    if (data.success) {
        alert('Updated');
        const cat = form.get('category');
        openBooks(cat);
        const bs = bootstrap.Modal.getInstance(document.getElementById('editModal'));
        if (bs) bs.hide();
    } else alert(data.message || 'Update failed');
});
