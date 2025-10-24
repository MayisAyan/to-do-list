<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<title>Register</title>
	<link rel="stylesheet" href="../style.css">
</head>

<body>
	<div class="container">
		<div class="registration-box">
			<h2>Register</h2>
			<form id="registerForm">
				<div class="textbox">
					<input type="text" id="username" name="username" placeholder="Username" required>
				</div>
				<div class="textbox">
					<input type="email" id="email" name="email" placeholder="Email" required>
				</div>
				<div class="textbox">
					<input type="password" id="passwordInput" name="password" placeholder="Password" required>
					<label>
						<input type="checkbox" onclick="togglePassword('passwordInput')"> Show Password
					</label>
				</div>
				<button type="submit" id="registerBtn">Register</button>
			</form>
			<p id="message"></p>
			<a href="login_form.php" id="login">Login</a>
		</div>
	</div>

	<script>
		function togglePassword(id) {
			const x = document.getElementById(id);
			x.type = x.type === 'password' ? 'text' : 'password';
		}

		document.getElementById('registerForm').addEventListener('submit', async (e) => {
			e.preventDefault();
			const username = e.target.username.value;
			const email = e.target.email.value;
			const password = e.target.password.value;
			const messageEl = document.getElementById('message');

			try {
				const response = await fetch('register.php', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json'
					},
					body: JSON.stringify({
						username,
						email,
						password
					})
				});

				const data = await response.json();

				if (response.ok) {
					messageEl.style.color = 'green';
					messageEl.textContent = data.message || 'Registered successfully!';
					setTimeout(() => {
						window.location.href = 'login_form.php';
					}, 1000);
				} else {
					messageEl.style.color = 'red';
					messageEl.textContent = data.error || 'Registration failed';
				}
			} catch (err) {
				console.error(err);
				messageEl.style.color = 'red';
				messageEl.textContent = 'Failed to register';
			}
		});
	</script>
</body>

</html>