import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\OrderController::proof
* @see app/Http/Controllers/OrderController.php:648
* @route '/api/orders/{order}/files/delivery-proof/{filename}'
*/
export const proof = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: proof.url(args, options),
    method: 'get',
})

proof.definition = {
    methods: ["get","head"],
    url: '/api/orders/{order}/files/delivery-proof/{filename}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OrderController::proof
* @see app/Http/Controllers/OrderController.php:648
* @route '/api/orders/{order}/files/delivery-proof/{filename}'
*/
proof.url = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            order: args[0],
            filename: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        order: typeof args.order === 'object'
        ? args.order.id
        : args.order,
        filename: args.filename,
    }

    return proof.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace('{filename}', parsedArgs.filename.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OrderController::proof
* @see app/Http/Controllers/OrderController.php:648
* @route '/api/orders/{order}/files/delivery-proof/{filename}'
*/
proof.get = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: proof.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OrderController::proof
* @see app/Http/Controllers/OrderController.php:648
* @route '/api/orders/{order}/files/delivery-proof/{filename}'
*/
proof.head = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: proof.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OrderController::signature
* @see app/Http/Controllers/OrderController.php:664
* @route '/api/orders/{order}/files/delivery-signature/{filename}'
*/
export const signature = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: signature.url(args, options),
    method: 'get',
})

signature.definition = {
    methods: ["get","head"],
    url: '/api/orders/{order}/files/delivery-signature/{filename}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OrderController::signature
* @see app/Http/Controllers/OrderController.php:664
* @route '/api/orders/{order}/files/delivery-signature/{filename}'
*/
signature.url = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            order: args[0],
            filename: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        order: typeof args.order === 'object'
        ? args.order.id
        : args.order,
        filename: args.filename,
    }

    return signature.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace('{filename}', parsedArgs.filename.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OrderController::signature
* @see app/Http/Controllers/OrderController.php:664
* @route '/api/orders/{order}/files/delivery-signature/{filename}'
*/
signature.get = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: signature.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OrderController::signature
* @see app/Http/Controllers/OrderController.php:664
* @route '/api/orders/{order}/files/delivery-signature/{filename}'
*/
signature.head = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: signature.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OrderMessageController::chat
* @see app/Http/Controllers/OrderMessageController.php:413
* @route '/api/orders/{order}/files/chat/{filename}'
*/
export const chat = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chat.url(args, options),
    method: 'get',
})

chat.definition = {
    methods: ["get","head"],
    url: '/api/orders/{order}/files/chat/{filename}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OrderMessageController::chat
* @see app/Http/Controllers/OrderMessageController.php:413
* @route '/api/orders/{order}/files/chat/{filename}'
*/
chat.url = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            order: args[0],
            filename: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        order: typeof args.order === 'object'
        ? args.order.id
        : args.order,
        filename: args.filename,
    }

    return chat.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace('{filename}', parsedArgs.filename.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OrderMessageController::chat
* @see app/Http/Controllers/OrderMessageController.php:413
* @route '/api/orders/{order}/files/chat/{filename}'
*/
chat.get = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chat.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OrderMessageController::chat
* @see app/Http/Controllers/OrderMessageController.php:413
* @route '/api/orders/{order}/files/chat/{filename}'
*/
chat.head = (args: { order: number | { id: number }, filename: string | number } | [order: number | { id: number }, filename: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: chat.url(args, options),
    method: 'head',
})

const files = {
    proof: Object.assign(proof, proof),
    signature: Object.assign(signature, signature),
    chat: Object.assign(chat, chat),
}

export default files