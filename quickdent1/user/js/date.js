// Handle form submission
    document.getElementById('accountForm').addEventListener('submit', function(e) {
      e.preventDefault();
      const phone = document.getElementById('phone').value;
      
      if (phone.trim() === '') {
        alert('Please enter a phone number');
        return;
      }

      // Send update to server
      fetch('../backend/update_user.php', {
        method: 'POST',
        credentials: 'include',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          phone: phone
        })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert('Changes saved successfully!');
        } else {
          alert('Error saving changes: ' + data.message);
        }
      })
      .catch(error => console.error('Error:', error));
    });

    // Reset form
    function resetForm() {
      location.reload();
    }

    // Initialize
    // Provide a small displayDate helper if missing elsewhere
    function displayDate() {
      try {
        const el = document.getElementById('currentDate');
        if (el) el.textContent = new Date().toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
      } catch (e) { /* ignore */ }
    }

    displayDate();