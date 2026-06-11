# AI Integration Guide

This guide explains how to set up and use the AI integration features in the Student AI Helper platform.

## Table of Contents
1. [AI Providers Supported](#ai-providers-supported)
2. [Setting Up AI Integration](#setting-up-ai-integration)
3. [Testing AI Connection](#testing-ai-connection)
4. [Troubleshooting](#troubleshooting)

## AI Providers Supported

The platform currently supports the following AI providers:

1. **OpenAI** (ChatGPT models like gpt-3.5-turbo, gpt-4)
2. **Google Gemini** (Gemini Pro, Gemini Ultra)
3. **Anthropic Claude** (Claude Instant, Claude 2)

## Setting Up AI Integration

1. Log in to the admin panel
2. Navigate to "AI Settings" from the dashboard
3. Fill in the following information:
   - **API Provider**: Select your AI provider (OpenAI, Gemini, or Claude)
   - **API Key**: Enter your API key from the selected provider
   - **Model Name**: Specify the model you want to use (see examples below)
   - **Set as active**: Check this box to activate the AI model

4. Click "Save Settings"

### Valid Model Names

**OpenAI Models:**
- gpt-3.5-turbo (recommended for cost-effectiveness and wide availability)
- gpt-4 (more capable but requires specific access)
- gpt-4-turbo (latest and most advanced)
- gpt-4o (optimized for speed)

**Google Gemini Models:**
- gemini-pro (standard model)
- gemini-1.5-pro (advanced model)
- gemini-1.5-flash (fast model)

**Anthropic Claude Models:**
- claude-3-haiku-20240307 (fastest and most compact)
- claude-3-sonnet-20240229 (balanced between intelligence and speed)
- claude-3-opus-20240229 (most powerful)

**Important Notes:**
1. Do not use the provider name (e.g., "OpenAI") as the model name. Always use a specific model identifier.
2. Some models like GPT-4 require specific access through your OpenAI account.
3. gpt-3.5-turbo is recommended for most educational use cases as it's cost-effective and widely available.

## Testing AI Connection

To test if your AI integration is working properly:

1. Log in to the admin panel
2. Navigate to "Test AI Connection" from the dashboard
3. You'll see your current AI settings displayed
4. Enter a test prompt in the text area (or use the default)
5. Click "Test AI Connection"
6. The AI response will be displayed, showing:
   - Explanation
   - Step-by-step solution
   - Examples
   - Related concepts

## How It Works

When a student submits a question:

1. The system retrieves the active AI settings
2. The question is sent to the configured AI provider
3. The AI response is parsed into structured format:
   - Explanation: A clear explanation of the concept
   - Steps: Step-by-step solution approach
   - Examples: Relevant examples and applications
   - Concepts: Related concepts and theories
4. Animation data is generated based on the content
5. Both AI response and animation data are stored in the database
6. The student can view the AI-generated answer with animations

## Troubleshooting

### Common Issues

1. **"AI settings not configured" error**
   - Solution: Make sure you've configured AI settings in the admin panel and marked them as active

2. **"Error calling AI API: HTTP error 404: The model does not exist"**
   - Solution: 
     - Try using a different model (gpt-3.5-turbo is widely available)
     - Check that your API key has access to the selected model
     - Verify your account has proper billing configured

3. **"Error calling AI API: HTTP error 401: Unauthorized"**
   - Solution: Check your API key for correctness and ensure it has the necessary permissions

4. **"Error calling AI API: HTTP error 429: Rate limit exceeded" or "You exceeded your current quota"**
   - Solution:
     - Check your OpenAI billing details and upgrade your plan if needed
     - Wait for your quota to reset (usually at the start of the next billing cycle)
     - Try using a different model like 'gpt-3.5-turbo' which has lower costs
     - Contact OpenAI support for assistance
     - Consider implementing request queuing or caching for high-traffic scenarios

5. **Slow response times**
   - This is normal for some AI providers
   - Responses typically take 5-15 seconds
   - The system handles timeouts gracefully

### API Key Security

- API keys are stored encrypted in the database
- Never expose API keys in client-side code
- Regularly rotate your API keys for security

### Model Selection Guidelines

Different models have different capabilities and costs:
- **gpt-3.5-turbo**: Fast, cost-effective, good for most educational questions (recommended for most use cases)
- **gpt-4**: More capable but slower and more expensive, requires specific access
- **gemini-pro**: Good alternative to GPT models
- **claude-3-sonnet**: Strong reasoning capabilities with balanced performance

Choose the model that best fits your needs, budget, and access level.

## Managing API Costs and Quotas

To effectively manage API costs and avoid quota issues:

1. **Monitor Usage**: Regularly check your API usage in your provider's dashboard
2. **Set Budget Alerts**: Configure billing alerts to notify you when you're approaching limits
3. **Use Cost-Effective Models**: For most educational questions, gpt-3.5-turbo provides excellent results at a fraction of the cost
4. **Implement Caching**: Consider caching common questions and answers to reduce API calls
5. **Rate Limiting**: Implement request rate limiting to prevent accidental quota overruns

### Anthropic Claude Specific Issues

If you're using Anthropic Claude and encounter billing errors:

1. **Credit Balance Issues**: If you see "Your credit balance is too low" errors:
   - Log in to your Anthropic console
   - Navigate to Plans & Billing
   - Purchase additional credits or upgrade your plan
   
2. **Model Cost Differences**: Different Claude models have different pricing:
   - **claude-3-haiku**: Lowest cost, fastest
   - **claude-3-sonnet**: Balanced cost and capability
   - **claude-3-opus**: Highest cost, most capable
   - **claude-3-5-sonnet**: Latest model with improved capabilities

Consider using claude-3-haiku for cost-sensitive applications.

## Customization

You can customize the AI behavior by modifying the prompt templates in the `includes/functions.php` file. Look for the `callAI` function and its provider-specific functions to adjust how questions are formatted before being sent to the AI.

## Future Enhancements

Planned improvements:
1. Support for more AI providers
2. Fine-tuned models for specific subjects
3. Improved animation generation based on content
4. Multi-language support
5. Voice-based question input