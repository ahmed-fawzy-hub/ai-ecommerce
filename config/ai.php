<?php

/*
 * Defaults for the AI features. Admins can change every value in the admin panel
 * (AI Settings page); a saved value there wins over the value here.
 *
 * Prompt placeholders: {name}, {category}, {brand}, {description}, {page_text}.
 */
return [
    'enabled' => true,
    'search_enabled' => true,
    'chatbot_enabled' => true,

    'model' => null, // null = OPENAI_MODEL from .env (config/services.php)
    'temperature' => 0.7,
    'max_tokens' => 800,

    'tone' => 'persuasive yet professional',
    'language' => 'English',
    'audience' => 'online shoppers',
    'extra_instructions' => '',

    // Length of generated descriptions (about this many words) and number of SEO keywords.
    'description_words' => 150,
    'keyword_count' => 8,

    'prompts' => [
        'product_content' => "Generate complete e-commerce product and SEO content for a product named '{name}' in the '{category}' category.",
        'category_content' => "Write the content of the '{name}' category page of an online store. Parent category: {category}.",
        'key_features' => "List the key features of the product '{name}' ({category}, brand {brand}). Product description: {description}",
        'faqs' => "Write the questions shoppers most often ask about the product '{name}' ({category}, brand {brand}), with helpful answers based on this description: {description}",
        'specifications' => "Extract the technical specifications of the product '{name}' (brand {brand}) from this text taken from the brand's website:\n\n{page_text}",
        'search' => 'Turn the shopper\'s search into filters for the product catalog.',
    ],
];
