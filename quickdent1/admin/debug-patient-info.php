<?php
/**
 * Debug Patient Info API
 * Use this to test the patient_info API endpoint
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Patient Info API</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        input { padding: 8px; font-size: 14px; margin: 5px 0; width: 100%; }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .response { background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin: 15px 0; border-radius: 4px; }
        pre { overflow-x: auto; }
        .error { color: #d32f2f; }
        .success { color: #388e3c; }
        h3 { margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug Patient Info API</h1>
        
        <h3>Test Patient Info Endpoint</h3>
        <label>Appointment ID:</label>
        <input type="number" id="appointmentId" placeholder="Enter appointment ID" value="1">
        <button onclick="testPatientInfo()">Fetch Patient Info</button>
        
        <div id="results"></div>

        <h3>Available Appointments</h3>
        <button onclick="listAppointments()">Load All Appointments</button>
        <div id="appointmentsList"></div>

        <h3>Database Status</h3>
        <button onclick="checkDatabaseStatus()">Check Database Connection</button>
        <div id="dbStatus"></div>
    </div>

    <script>
        async function testPatientInfo() {
            const id = document.getElementById('appointmentId').value;
            if (!id) {
                alert('Please enter an appointment ID');
                return;
            }

            const resultsDiv = document.getElementById('results');
            resultsDiv.innerHTML = '<p>Loading...</p>';

            try {
                const response = await fetch(`../backend/patient_info.php?id=${id}`);
                const data = await response.json();

                let html = '<div class="response">';
                html += '<strong>Status:</strong> ' + (data.ok ? '<span class="success">✓ OK</span>' : '<span class="error">✗ FAILED</span>') + '<br>';
                html += '<strong>Response:</strong><pre>' + JSON.stringify(data, null, 2) + '</pre>';
                
                if (!data.ok) {
                    html += '<p class="error"><strong>Error:</strong> ' + data.message + '</p>';
                }
                
                if (data.user) {
                    html += '<p><strong>User Found:</strong> ' + data.user.username + ' (ID: ' + data.user.id + ')</p>';
                } else {
                    html += '<p class="error"><strong>User Found:</strong> No</p>';
                }

                html += '</div>';
                resultsDiv.innerHTML = html;
            } catch (error) {
                resultsDiv.innerHTML = '<div class="response error"><strong>Error:</strong> ' + error.message + '</div>';
            }
        }

        async function listAppointments() {
            const listDiv = document.getElementById('appointmentsList');
            listDiv.innerHTML = '<p>Loading appointments...</p>';

            try {
                const response = await fetch('../backend/appointments.php?action=list');
                if (!response.ok) throw new Error('Failed to fetch appointments');
                
                const appointments = await response.json();
                
                if (!Array.isArray(appointments)) {
                    listDiv.innerHTML = '<p class="error">Invalid response format</p>';
                    return;
                }

                let html = '<div class="response"><table style="width:100%; border-collapse: collapse;">';
                html += '<tr style="background: #f0f0f0;"><th style="border: 1px solid #ddd; padding: 8px;">ID</th><th style="border: 1px solid #ddd; padding: 8px;">Patient</th><th style="border: 1px solid #ddd; padding: 8px;">Date</th><th style="border: 1px solid #ddd; padding: 8px;">User ID</th><th style="border: 1px solid #ddd; padding: 8px;">Status</th></tr>';
                
                appointments.forEach(apt => {
                    html += '<tr>';
                    html += '<td style="border: 1px solid #ddd; padding: 8px;"><button onclick="document.getElementById(\'appointmentId\').value=' + apt.id + '; testPatientInfo();">' + apt.id + '</button></td>';
                    html += '<td style="border: 1px solid #ddd; padding: 8px;">' + (apt.patient || '--') + '</td>';
                    html += '<td style="border: 1px solid #ddd; padding: 8px;">' + (apt.appointment_date || '--') + '</td>';
                    html += '<td style="border: 1px solid #ddd; padding: 8px;">' + (apt.user_id || '--') + '</td>';
                    html += '<td style="border: 1px solid #ddd; padding: 8px;">' + (apt.status || '--') + '</td>';
                    html += '</tr>';
                });
                
                html += '</table></div>';
                listDiv.innerHTML = html;
            } catch (error) {
                listDiv.innerHTML = '<p class="error">Error: ' + error.message + '</p>';
            }
        }

        async function checkDatabaseStatus() {
            const dbDiv = document.getElementById('dbStatus');
            dbDiv.innerHTML = '<p>Checking...</p>';

            try {
                const response = await fetch('../backend/ping.php');
                const data = await response.json();
                
                let html = '<div class="response">';
                if (data.status === 'ok') {
                    html += '<p class="success">✓ Database connection: OK</p>';
                    if (data.db_info) {
                        html += '<p><strong>Database:</strong> ' + data.db_info + '</p>';
                    }
                } else {
                    html += '<p class="error">✗ Database connection: FAILED</p>';
                }
                html += '</div>';
                
                dbDiv.innerHTML = html;
            } catch (error) {
                dbDiv.innerHTML = '<p class="error">Error: ' + error.message + '</p>';
            }
        }

        // Auto-load on page load
        window.addEventListener('load', () => {
            listAppointments();
            checkDatabaseStatus();
        });
    </script>
</body>
</html>
