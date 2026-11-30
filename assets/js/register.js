document.addEventListener('DOMContentLoaded', function () {
    const roleStudent    = document.getElementById('roleStudent');
    const roleNonStudent = document.getElementById('roleNonStudent');
    const studentFields  = document.querySelectorAll('.student-field');
    const nonStdFields   = document.querySelectorAll('.non-student-field');
    const emailInput     = document.getElementById('emailInput');

    if (!roleStudent || !roleNonStudent) return;

    function toggleRoleFields() {
        const isStudent = roleStudent.checked;

        studentFields.forEach(el => {
            el.classList.toggle('d-none', !isStudent);
            el.querySelectorAll('input, select').forEach(input => {
                input.required = isStudent;
            });
        });

        nonStdFields.forEach(el => {
            el.classList.toggle('d-none', isStudent);
            const nic = el.querySelector('input[name="nic_number"]');
            if (nic) nic.required = !isStudent;
        });

        if (emailInput) {
            emailInput.placeholder = isStudent ? 'name@student.niibs.lk' : 'you@example.com';
        }
    }

    roleStudent.addEventListener('change', toggleRoleFields);
    roleNonStudent.addEventListener('change', toggleRoleFields);
    toggleRoleFields(); // Page load වෙද්දීම run කරන්න
});