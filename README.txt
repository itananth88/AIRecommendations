Anandan_AIRecommendations – AI-Based Product Recommendation Engine for Magento 2

The Anandan_AIRecommendations module adds intelligent, AI-powered product recommendations to your Magento 2 store.
It uses vector embeddings generated from product attributes (name, SKU, description, meta, etc.) and compares similarity via Ollama, a free and local LLM (Large Language Model) runtime.

🚀 Features

✅ Automatically generates product embeddings using Ollama
✅ AI-based product similarity using cosine distance
✅ Configurable number of recommendations per product
✅ Adjustable similarity distance for accuracy control
✅ Works for both guests and logged-in users
✅ Fully local — no external API costs or OpenAI dependencies


🧩 Prerequisites
Requirement	Minimum Version
Magento	2.4.x
PHP	8.1+
Composer	2.x
cURL	Enabled
GuzzleHTTP	Installed (Magento already includes it)
Ollama	Installed locally

⚙️ 1. Install the Module

Copy the module into your Magento installation:

mkdir -p app/code/Anandan/AIRecommendations
cp -R Anandan_AIRecommendations/* app/code/Anandan/AIRecommendations/


Then run Magento setup commands:

bin/magento module:enable Anandan_AIRecommendations
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush

🤖 2. Install Ollama (Local AI Engine)

Ollama lets you run open-source LLMs (like LLaMA, Mistral, Phi, etc.) locally.

🧱 Installation

Linux / macOS:

curl -fsSL https://ollama.com/install.sh | sh


Windows:
Download and install from https://ollama.com/download

⚡ Run Ollama Service

Start the local Ollama API server:

ollama serve


It runs at:

http://127.0.0.1:11434

📦 Pull an Embedding Model

Pull the lightweight embedding model:

ollama pull nomic-embed-text


This model converts text into embeddings used for similarity comparison.

🧠 Optional: Smaller Chat Models

If you want a conversational model too:

ollama pull phi3:mini

🔧 3. Configure the Module

Go to Admin → Stores → Configuration → AI Recommendations → General Settings

Setting	Description	Example
Chroma / API URL	Your Ollama API base URL	http://127.0.0.1:11434
Recommendation Limit	Number of products to display	5
Similarity Distance	Adjust accuracy (0.1–1.0)	0.7
🧩 4. Generate Product Embeddings

Once Ollama is running, generate embeddings for all products:

bin/magento anandan:ai:generate-embeddings


✅ This command:

Iterates through all products in batches

Sends their text (name, SKU, description) to Ollama

Stores their embeddings for AI-based matching

🧮 5. How It Works

Each product’s key text fields are converted into vector embeddings using Ollama (nomic-embed-text).

When a customer views a product, the system computes similarity between its vector and others.

Closest vectors (most similar products) are displayed as recommendations.

🛍️ 6. Frontend Display

The recommendations are shown using:

app/code/Anandan/AIRecommendations/view/frontend/templates/recommendations.phtml


You can include this block in your product page layout XML:

<block class="Anandan\AIRecommendations\Block\Recommendations"
       name="ai.recommendations"
       template="Anandan_AIRecommendations::recommendations.phtml"/>

⚠️ Troubleshooting
❌ Error: “address already in use”

Error: listen tcp 127.0.0.1:11434: bind: address already in use

→ Another Ollama process is already running.
Fix:

pkill ollama
ollama serve

❌ Error: “model requires more system memory”

unable to load full model on GPU

This means the model is too large for your RAM or VRAM.

Fix options:

Use a smaller model:

ollama pull nomic-embed-text


Force CPU mode:

OLLAMA_NO_GPU=true ollama serve

🔍 Example Ollama Test

Verify Ollama responds correctly before using Magento:

curl -X POST http://127.0.0.1:11434/api/embeddings \
  -H "Content-Type: application/json" \
  -d '{
    "model": "nomic-embed-text",
    "prompt": "Hydraulic steel pump industrial machine"
  }'


Expected response:

{"embedding":[0.013, -0.002, 0.054, ... ]}

🧰 7. Console Command Details

File: Model/Console/GenerateEmbeddings.php

Usage:

bin/magento anandan:ai:generate-embeddings


Logic:

Loads all products in batches (default: 50)

Generates embeddings for each

Skips already processed products

Outputs progress to console

🧾 License

MIT License — © 2025 Anandan

💬 Support

For installation or customization help, contact:
Anandan AI Labs
📧 itananth88@gmail.com
