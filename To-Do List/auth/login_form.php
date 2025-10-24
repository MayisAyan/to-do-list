<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<title>Login</title>
	<link rel="stylesheet" href="../style.css">
</head>

<body>
	<div class="container">
		<div class="login-box">
			<h2>Login</h2>
			<form id="loginForm">
				<div class="textbox">
					<input type="text" id="username" name="username" placeholder="Username" required>
				</div>
				<div class="textbox">
					<input type="password" id="passwordInput" name="password" placeholder="Password" required>
					<label>
						<input type="checkbox" onclick="togglePassword('passwordInput')"> Show Password
					</label>
				</div>
				<button type="submit" id="loginBtn">Login</button>
			</form>
			<p id="message"></p>
			<a href="register_form.php" id="register">Register</a>
		</div>
	</div>

	<script>
		function togglePassword(id) {
			const x = document.getElementById(id);
			x.type = x.type === 'password' ? 'text' : 'password';
		}

		document.getElementById('loginForm').addEventListener('submit', async (e) => {
			e.preventDefault();
			const username = e.target.username.value;
			const password = e.target.password.value;
			const messageEl = document.getElementById('message');

			try {
				const response = await fetch('login.php', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json'
					},
					body: JSON.stringify({
						username,
						password
					})
				});

				const data = await response.json();
				if (response.ok) {
					localStorage.setItem('token', data.token);
					messageEl.style.color = 'green';
					messageEl.textContent = 'Login successful! Redirecting...';
					setTimeout(() => {
						window.location.href = 'me_form.php';
					}, 1000);
				} else {
					messageEl.style.color = 'red';
					messageEl.textContent = data.error || 'Login failed';
				}
			} catch (err) {
				console.error(err);
				messageEl.style.color = 'red';
				messageEl.textContent = 'Failed to login';
			}
		});
	</script>
</body>

</html>