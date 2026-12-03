SHELL := /bin/sh

.PHONY: help install dev build start lint typecheck format check

help:
	@echo "Crawler dashboard - frontend commands"
	@echo ""
	@echo "  make install    Install dependencies"
	@echo "  make dev        Start the dev server on port 3000"
	@echo "  make build      Production build"
	@echo "  make lint       Run ESLint"
	@echo "  make typecheck  Run TypeScript checks"
	@echo "  make format     Format with Prettier"
	@echo "  make check      Lint + typecheck + format check"

install:
	npm install

dev:
	npm run dev

build:
	npm run build

start:
	npm run start

lint:
	npm run lint

typecheck:
	npm run typecheck

format:
	npm run format

check:
	npm run lint && npm run typecheck && npm run format:check
