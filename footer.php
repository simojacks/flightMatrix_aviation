<div class="footer footer-professional footer-gradient footer-shadow footer-backdrop">
  <p>© Copyright 2026 <span class="brand">FlightMatrix Aviation</span> All Rights Reserved.</p>
</div>

<style>
	/* =====================================================
	   PROFESSIONAL FOOTER STYLING
	===================================================== */

	.footer {
		background: linear-gradient(135deg, #0a3d62 0%, #1e5f8a 50%, #3498db 100%);
		color: #fff;
		padding: 25px 0;
		text-align: center;
		border-top: 3px solid #00d9ff;
		margin-top: auto;
		position: relative;
		overflow: hidden;
		backdrop-filter: blur(8px);
		box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.2), 0 20px 60px rgba(0, 0, 0, 0.3);
	}

	.footer::before {
		content: '';
		position: absolute;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background: linear-gradient(90deg, rgba(52, 152, 219, 0.1), transparent, rgba(52, 152, 219, 0.1));
		pointer-events: none;
	}

	.footer::after {
		content: '';
		position: absolute;
		top: -50%;
		right: -10%;
		width: 400px;
		height: 400px;
		background: radial-gradient(circle, rgba(255, 255, 255, 0.08), transparent);
		border-radius: 50%;
		animation: float 8s ease-in-out infinite;
	}

	@keyframes float {
		0%, 100% { transform: translateY(0px); }
		50% { transform: translateY(-15px); }
	}

	.footer p {
		margin: 0;
		font-size: 0.95rem;
		position: relative;
		z-index: 2;
		font-weight: 500;
		display: flex;
		align-items: center;
		justify-content: center;
		gap: 8px;
		text-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
		letter-spacing: 0.5px;
	}

	.footer .brand {
		font-weight: 800;
		font-size: 1rem;
		background: linear-gradient(135deg, #00d9ff, #fff);
		-webkit-background-clip: text;
		-webkit-text-fill-color: transparent;
		background-clip: text;
		text-transform: uppercase;
		letter-spacing: 1px;
		transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
		display: inline-block;
	}

	.footer:hover .brand {
		transform: scale(1.08);
		filter: brightness(1.15);
	}

	.footer:hover {
		box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.3), 0 25px 80px rgba(0, 0, 0, 0.4);
	}

	@media (max-width: 768px) {
		.footer {
			padding: 20px 0;
		}

		.footer p {
			font-size: 0.85rem;
			flex-wrap: wrap;
		}

		.footer .brand {
			font-size: 0.9rem;
		}
	}
</style>